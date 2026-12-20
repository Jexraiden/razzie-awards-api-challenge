# PHP readability guidelines

These guidelines apply to new or modified application PHP code. Reviewers assess whether each choice improves readability; they are not mechanical CI limits.

- Assign a database query result to a descriptive variable before using it inside a loop, conditional, or closure.
- Assign the result of a long method chain or object access to a descriptive variable before using it inside a loop, conditional, or closure. Avoid intermediate variables that obscure a simple expression.
- Prefer lines of at most 100 columns. Break longer expressions using idiomatic PHP formatting when that makes them easier to scan.

Existing code outside the changed scope can be updated when it is next modified. Laravel Pint and PHPStan remain the automated checks; code review applies these guidelines.
