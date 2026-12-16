---
extensions:
  footnotes: true
  pygments: true
  toc: true
tags: ["php", "rust"]
title: "RSPHP Part 3: C-based Macros"
---

# RSPHP Part 3: C-based Macros

In my last two blog posts about RSPHP, I talked about
[generating FFI bindings][blog-rsphp-sys] for PHP's C ABI (the
[`rsphp-sys` crate][crate-sys]), and
[some tools to simplify that process][blog-rsphp-build-tools] (the
[`rsphp-build-tools` crate][crate-build-tools]). Today, I want to talk about
the next crate for supporting PHP extensions written in Rust:
[`rsphp-macros-c`][crate-macros-c].

References to PHP use the latest stable release as of writing (PHP 8.6.0),
likewise with Rust (Rust 1.100.1). References to the RSPHP crates are for the
latest releases, currently version 0.1.3 for all of the RSPHP crates.

## Macros Everywhere

As I mentioned in the last blog post, I've heard it said that PHP isn't really
written in C, but rather in a macro language built on top of C, and to some
extent, that is true. PHP uses macros *everywhere*. Consider, for example, the
implementation of [`ReflectionFunction::isDisabled()`][docs-RefFunc-disabled].
Since PHP 8.0, this function has always returned false. This might be the
simplest function currently in PHP - if it was written in PHP, it would look
something like

```php
<?php
class ReflectionFunction {
	// ... other parts of the class
	#[\Deprecated(
		since: '8.0',
		message: "as ReflectionFunction can no longer be constructed for disabled functions",
	)]
	public function isDisabled(): bool {
		return false;
	}
}
```

But, since the method is provided by the Reflection extension, it is written in
C. The [current implementation][gh-RefFunct-disabled] is

```c
ZEND_METHOD(ReflectionFunction, isDisabled)
{
	ZEND_PARSE_PARAMETERS_NONE();

	/* A disabled function cannot be queried using Reflection. */
	RETURN_FALSE;
}
```

Let's expand those macros. Note that unlike Rust's macros, which operate on
token trees and expand into Rust syntax, C preprocessor macros perform textual
substitution on preprocessor tokens before the code is compiled. As a result, C
macros can manipulate identifiers, declarations, and expressions in ways that
ordinary functions cannot.

### Function Declaration

To make this a bit easier to read, I'm showing the definitions for 
[`ZEND_METHOD`][gh-ZEND_METHOD],
[`ZEND_NAMED_FUNCTION`][gh-ZEND_NAMED_FUNCTION],
[`INTERNAL_FUNCTION_PARAMETERS`][gh-INTERNAL_FUNCTION_PARAMETERS],
[`ZEND_FASTCALL`][gh-ZEND_FASTCALL], and
[`ZEND_GCC_VERSION`][gh-ZEND_GCC_VERSION] all together. In reality, these are
spread out across three different C header files in the php-src codebase.

```c
// From zend_API.h
#define ZEND_METHOD(classname, name)	ZEND_NAMED_FUNCTION(zim_##classname##_##name)

#define ZEND_NAMED_FUNCTION(name)		void ZEND_FASTCALL name(INTERNAL_FUNCTION_PARAMETERS)

// From zend.h
#define INTERNAL_FUNCTION_PARAMETERS zend_execute_data *execute_data, zval *return_value

// From zend_portability.h
#if defined(__GNUC__) && ZEND_GCC_VERSION >= 3004 && defined(__i386__)
# define ZEND_FASTCALL __attribute__((fastcall))
#elif defined(_MSC_VER)
# define ZEND_FASTCALL __vectorcall
#else
# define ZEND_FASTCALL
#endif

#ifdef __GNUC__
# define ZEND_GCC_VERSION (__GNUC__ * 1000 + __GNUC_MINOR__)
#else
# define ZEND_GCC_VERSION 0
#endif
```

The first three are used to declare a C function taking two arguments, a pointer
to a [`zend_execute_data`][docs-zed], PHP's internal model of the execution
context, and a pointer to a [`zval`][docs-zval] where the return value should
be written.

The `ZEND_FASTCALL` preprocessor macro specifies a calling convention that may
pass arguments (to the C function) using registers, and `ZEND_GCC_VERSION`
encodes the GCC-compatible compiler version, or zero if `__GNUC__` is not
defined.

All of that is just to expand the first of the three macros being used here!

### Argument Parsing

Similarly, `ZEND_PARSE_PARAMETERS_NONE` uses a number of other macros in its
definition. The definitions for
[`ZEND_PARSE_PARAMETERS_NONE`][gh-ZEND_PARSE_PARAMETERS_NONE],
[`UNEXPECTED`][gh-UNEXPECTED] (a wrapper for the `__builtin_expect` compiler
hint), [`ZEND_NUM_ARGS`][gh-ZEND_NUM_ARGS], [`EX_NUM_ARGS`][gh-EX_NUM_ARGS], and
[`ZEND_CALL_NUM_ARGS`][gh-ZEND_CALL_NUM_ARGS], shown together below, are also
spread across three different files in the php-src codebase.

```c
// From zend_API.h
#define ZEND_PARSE_PARAMETERS_NONE() do { \
		if (UNEXPECTED(ZEND_NUM_ARGS() != 0)) { \
			zend_wrong_parameters_none_error(); \
			return; \
		} \
	} while (0)

#define ZEND_NUM_ARGS()						EX_NUM_ARGS()

// From zend_portability.h
#ifdef PHP_HAVE_BUILTIN_EXPECT
# define EXPECTED(condition)   __builtin_expect(!!(condition), 1)
# define UNEXPECTED(condition) __builtin_expect(!!(condition), 0)
#else
# define EXPECTED(condition)   (condition)
# define UNEXPECTED(condition) (condition)
#endif

// From zend_compile.h
#define EX_NUM_ARGS()			ZEND_CALL_NUM_ARGS(execute_data)

#define ZEND_CALL_NUM_ARGS(call) \
	(call)->This.u2.num_args
```

Have you picked up on the pattern yet? It's macros all the way down.

### Return Value

And now, we just need to expand `RETURN_FALSE`. See the definitions of
[`RETURN_FALSE`][gh-RETURN_FALSE] and the other macros it uses,
[`RETVAL_FALSE`][gh-RETVAL_FALSE], [`ZVAL_FALSE`][gh-ZVAL_FALSE],
[`Z_TYPE_INFO_P`][gh-Z_TYPE_INFO_P], [`Z_TYPE_INFO`][gh-Z_TYPE_INFO], and
[`IS_FALSE`][gh-IS_FALSE]:

```c
// From zend_API.h
#define RETURN_FALSE					do { RETVAL_FALSE; return; } while (0)

#define RETVAL_FALSE					ZVAL_FALSE(return_value)

// From zend_types.h
#define ZVAL_FALSE(z) do {				\
		Z_TYPE_INFO_P(z) = IS_FALSE;	\
	} while (0)

#define Z_TYPE_INFO(zval)			(zval).u1.type_info
#define Z_TYPE_INFO_P(zval_p)		Z_TYPE_INFO(*(zval_p))

#define IS_FALSE					2
```

You might notice that some C macros use `do { ... } while (0)` patterns. This
is a common C preprocessor idiom that allows a macro with multiple statements
to behave syntactically like a single statement, including when it is followed
by a semicolon.

### Recap

So, to summarize, the very simple function

```c
ZEND_METHOD(ReflectionFunction, isDisabled)
{
	ZEND_PARSE_PARAMETERS_NONE();

	/* A disabled function cannot be queried using Reflection. */
	RETURN_FALSE;
}
```

expands with the following macros:

* `ZEND_METHOD` -> `ZEND_NAMED_FUNCTION`
  * -> `ZEND_FASTCALL` -> `ZEND_GCC_VERSION`
  * -> `INTERNAL_FUNCTION_PARAMETERS`
* `ZEND_PARSE_PARAMETERS_NONE`
  * -> `UNEXPECTED`
  * -> `ZEND_NUM_ARGS` -> `EX_NUM_ARGS` -> `ZEND_CALL_NUM_ARGS`
* `RETURN_FALSE` -> `RETVAL_FALSE` -> `ZVAL_FALSE`
  * -> `Z_TYPE_INFO_P` -> `Z_TYPE_INFO`
  * -> `IS_FALSE`

and becomes (if `ZEND_FASTCALL` expands to nothing, and so does `UNEXPECTED`)

```c
void zim_ReflectionFunction_isDisabled(zend_execute_data *execute_data, zval *return_value)
{
	do {
		if (((execute_data)->This.u2.num_args != 0)) {
			zend_wrong_parameters_none_error();
			return;
		}
	} while (0);

	/* A disabled function cannot be queried using Reflection. */
	do {
		do {
			(*(return_value)).u1.type_info = 2;
		} while (0);
		return;
	} while (0);
}
```

That is a lot of macros!

## Rust Versions

Many of these C macros are unsuitable for conversion to Rust macros 
(specifically, [declarative macros][ref-declarative] - I'll address procedural
macros later on):

* `ZEND_METHOD`: creates a new identifier (the function name) by concatenating
different parts, which is not yet possible in Rust without helper crates like
[paste][crate-paste].[^unstable-feature]
* `INTERNAL_FUNCTION_PARAMETERS`: expands to multiple items, which is not
allowed for Rust declarative macros - compilation would fail with

  > error: macro expansion ignores `,` and any tokens following

  if implemented using a declarative macro.
* `ZEND_GCC_VERSION`: this is the purview of the `rsphp-sys` crate's bindings.
* `UNEXPECTED`: the potential Rust equivalent,
[`core::hint::unlikely()`][docs-unlikely], is not yet stable.
* `EX_NUM_ARGS` (and thus `ZEND_NUM_ARGS`): these rely on there being a variable
`execute_data` in scope; while Rust procedural macros can emit identifiers that
resolve to variables in the calling context
([see reference][ref-macro.proc.hygiene]), the same is not true of declarative
macros ([reference][ref-macro.decl.hygiene.intro]), which have mixed-site
hygiene.
* `RETVAL_FALSE` (and thus `RETURN_FALSE`): these similarly rely on the
`return_value` variable being in scope.
* `IS_FALSE`: this is the purview of the `rsphp-sys` crate's bindings.

But, some of these are entirely possible to convert to Rust declarative macros:

* [`ZEND_CALL_NUM_ARGS`][docs-ZEND_CALL_NUM_ARGS]
* [`ZVAL_FALSE`][docs-ZVAL_FALSE]
* [`Z_TYPE_INFO_P`][docs-Z_TYPE_INFO_P]
* [`Z_TYPE_INFO`][docs-Z_TYPE_INFO]

and they are indeed provided by the macros-c crate.

## Differences with C

### Mutability

When it came to porting the C macros to Rust, the biggest difference I
encountered was that Rust's strict separation of mutable and immutable
references made some macros impossible to implement effectively.

Consider the `Z_TYPE_INFO_P` macro, which accesses the type information of a
`zval` pointer. Should this return the current type information, or a mutable
reference to it?

* If it returns just the current type information, it cannot be used to set the
type information the way `ZVAL_FALSE` (in C) does:

	```c
	Z_TYPE_INFO_P(z) = IS_FALSE;
	```

* If it returns a mutable reference to the type information, it cannot be used
with immutable references, even as a getter.

<!--
https://play.rust-lang.org/?version=stable&mode=debug&edition=2024&gist=661b9756d04799e4f66aa281260c17be
-->

The underlying reason for this limitation is that Rust macros cannot distinguish
whether their expansion is being used as an assignment target or
as a value expression. They have no access to the surrounding expression context
where they are used; they can only change behavior based on the input tokens.

Neither option allows for using the Rust macro in all of the same ways as the C
macro. I chose to go with returning the current type information, and similarly
for other macros that could be used for both fetching values or assigning them,
but it meant that various other macros (e.g. `ZVAL_FALSE`) needed to be updated
to inline the logic that would otherwise live in a helper macro.

### Tagged Unions

One feature of Rust, [block expressions][ref-block-expr], makes some Rust macros
more powerful than the original C macro they are based on. Consider the various
getters for the zval union variants, e.g. [`Z_STR!`][docs-Z_STR], which
interprets the value of a zval as a pointer to a string.

In C, the `Z_STR` macro [is defined as][gh-Z_STR]

```c
#define Z_STR(zval)					(zval).value.str
```

i.e. it just blindly interprets the union value to be the string pointer
variant. In Rust, a block expression can be used to both assert that the zval
is holding the correct type, *and* return the inner value. The rsphp-macros-c
version of `Z_STR` is thus roughly:[^z-str]

```rust
macro_rules! Z_STR {
	($zval:expr) => {
		{
			let u1 = $zval.u1;
			std::assert_matches!(
				// SAFETY: always okay to read from the `v` field, union is
				// to allow setting more information at once
				unsafe { u1.v.type_ },
				rsphp_sys::IS_STRING,
				concat!("Zval type expected to match ", stringify!(rsphp_sys::IS_STRING))
			);
			// Outside of `unsafe` block
			let value = $zval.value;
			// SAFETY: type verified above
			unsafe { value.str_ }
		}
	}
}
```

While the C comma operator could in theory be used by the corresponding C macros
to assert that values have the correct types, in the C code, these getter macros
(like `Z_STR`) are also used as setters. Since the C comma operator does not
produce a writable location ("lvalue"), adding type assertions to the existing
macros would be a breaking change for any PHP extensions using those macros.

<!-- Comma operator not providing an lvalue: n3220 6.5.18 #2 fn 114 -->

Thus, C extensions leave it up to the developer to ensure that values have the
correct types. Since the Rust macros are *not* being used to provide mutable
references to values, they *can* add these assertions.

## Procedural Macros

I mentioned that some macros that would not be possible to recreate with Rust's
declarative macros might be possible to implement with
[procedural macros][ref-procedural]. However, I opted against doing so for a few
reasons:

* Unhygienic macros are hard to reason about. The C macros declare and use two
variables (`execute_data` and `return_value`) that are mentioned nowhere in the
actual implementation. While the trivial example of
`ReflectionFunction::isDisabled()` could delegate all of the interactions with
those variables to existing macros, more complicated functions might need to
manually interact with those variables. Unless you know that `ZEND_METHOD`
internally includes parameter definitions, the sudden use of previously
undeclared variables is very confusing.

* Dealing with raw pointers is not idiomatic Rust. Rather than blindly porting
the C macros to Rust, and using raw pointers everywhere, PHP extensions written
in Rust should try to follow Rust idioms to the extent possible, meaning that
the pointers are converted to (mutable) references when needed. Yes, a number
of the C macros converted to Rust declarative macros still use raw pointers, but
it is easier to tell when that happens by looking at the definition of
declarative macros, compared with trying to examine procedural macros.

* The goal of the `rsphp-macros-c` crate isn't to reproduce the C preprocessor
in Rust. Instead, it provides familiar equivalents to C macros where doing so
makes sense, while also taking advantage of Rust features like the type system
and safety guarantees.

## Even More Macros

We've discussed the `rsphp-macros-c` crate, but that isn't the end of the macros
provided by RSPHP. A number of macros are also exported by the
[`rsphp-macros-rs` crate][crate-macros-rs], which provides macros that are less
closely aligned with PHP's C macros. In my next post, we'll explore those
macros.

[^unstable-feature]: There is an unstable Rust feature,
[`macro_metavar_expr_concat`][gh-rust-124225], that might at some point provide
support for concatenating parts into a new identifier without extra crates.

[^z-str]: The actual definition of [`Z_STR!`][docs-Z_STR] is a bit more
complicated, since it is built using a helper macro, and the assertion of the
type can be disabled by not using the `verify_zval_types` crate feature, but the
point still holds.

[blog-rsphp-build-tools]: ./20261120-rsphp-build-tools
[blog-rsphp-sys]: ./20261106-rsphp-bindings
[crate-build-tools]: https://crates.io/crates/rsphp-build-tools
[crate-macros-c]: https://crates.io/crates/rsphp-macros-c
[crate-macros-rs]: https://crates.io/crates/rsphp-macros-rs
[crate-paste]: https://crates.io/crates/paste
[crate-sys]: https://crates.io/crates/rsphp-sys
[docs-RefFunc-disabled]: https://www.php.net/manual/en/reflectionfunction.isdisabled.php
[docs-unlikely]: https://doc.rust-lang.org/1.100.1/core/hint/fn.unlikely.html
[docs-Z_STR]: https://docs.rs/rsphp-macros-c/0.1.3/rsphp_macros_c/macro.Z_STR.html
[docs-Z_TYPE_INFO_P]: https://docs.rs/rsphp-macros-c/0.1.3/rsphp_macros_c/macro.Z_TYPE_INFO_P.html
[docs-Z_TYPE_INFO]: https://docs.rs/rsphp-macros-c/0.1.3/rsphp_macros_c/macro.Z_TYPE_INFO.html
[docs-zed]: https://docs.rs/rsphp-sys/0.1.3/rsphp_sys/type.zend_execute_data.html
[docs-ZEND_CALL_NUM_ARGS]: https://docs.rs/rsphp-macros-c/0.1.3/rsphp_macros_c/macro.ZEND_CALL_NUM_ARGS.html
[docs-ZVAL_FALSE]: https://docs.rs/rsphp-macros-c/0.1.3/rsphp_macros_c/macro.ZVAL_FALSE.html
[docs-zval]: https://docs.rs/rsphp-sys/0.1.3/rsphp_sys/type.zval.html
[gh-EX_NUM_ARGS]: https://github.com/php/php-src/blob/PHP-8.6.0/Zend/zend_compile.h#L735
[gh-INTERNAL_FUNCTION_PARAMETERS]: https://github.com/php/php-src/blob/PHP-8.6.0/Zend/zend.h#L48
[gh-IS_FALSE]: https://github.com/php/php-src/blob/PHP-8.6.0/Zend/zend_types.h#L647
[gh-RefFunct-disabled]: https://github.com/php/php-src/blob/PHP-8.6.0/ext/reflection/php_reflection.c#L1935
[gh-RETURN_FALSE]: https://github.com/php/php-src/blob/PHP-8.6.0/Zend/zend_API.h#L1173
[gh-RETVAL_FALSE]: https://github.com/php/php-src/blob/PHP-8.6.0/Zend/zend_API.h#L1145
[gh-rust-124225]: https://github.com/rust-lang/rust/issues/124225
[gh-UNEXPECTED]: https://github.com/php/php-src/blob/PHP-8.6.0/Zend/zend_portability.h#L460
[gh-Z_STR]: https://github.com/php/php-src/blob/PHP-8.6.0/Zend/zend_types.h#L1085
[gh-Z_TYPE_INFO_P]: https://github.com/php/php-src/blob/PHP-8.6.0/Zend/zend_types.h#L717
[gh-Z_TYPE_INFO]: https://github.com/php/php-src/blob/PHP-8.6.0/Zend/zend_types.h#L716
[gh-ZEND_CALL_NUM_ARGS]: https://github.com/php/php-src/blob/PHP-8.6.0/Zend/zend_compile.h#L712
[gh-ZEND_FASTCALL]: https://github.com/php/php-src/blob/PHP-8.6.0/Zend/zend_portability.h#L339
[gh-ZEND_GCC_VERSION]: https://github.com/php/php-src/blob/PHP-8.6.0/Zend/zend_portability.h#L74
[gh-ZEND_METHOD]: https://github.com/php/php-src/blob/PHP-8.6.0/Zend/zend_API.h#L76
[gh-ZEND_NAMED_FUNCTION]: https://github.com/php/php-src/blob/PHP-8.6.0/Zend/zend_API.h#L74
[gh-ZEND_NUM_ARGS]: https://github.com/php/php-src/blob/PHP-8.6.0/Zend/zend_API.h#L536
[gh-ZEND_PARSE_PARAMETERS_NONE]: https://github.com/php/php-src/blob/PHP-8.6.0/Zend/zend_API.h#L1742
[gh-ZVAL_FALSE]: https://github.com/php/php-src/blob/PHP-8.6.0/Zend/zend_types.h#L1167
[ref-block-expr]: https://doc.rust-lang.org/1.100.1/reference/expressions/block-expr.html
[ref-declarative]: https://doc.rust-lang.org/1.100.1/reference/macros-by-example.html
[ref-macro.decl.hygiene.intro]: https://doc.rust-lang.org/1.100.1/reference/macros-by-example.html#r-macro.decl.hygiene.intro
[ref-macro.proc.hygiene]: https://doc.rust-lang.org/1.100.1/reference/procedural-macros.html#r-macro.proc.hygiene
[ref-procedural]: https://doc.rust-lang.org/1.100.1/reference/procedural-macros.html
