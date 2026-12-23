# 004. One base class for checked values

**Problem.** IDNP, IDNO, IBAN and phones need the same four operations: `isValid`, `check`, `parse`, `tryParse`.

**Options.** Repeat them in each class; separate validator classes; one abstract class `Value`.

**Choice.** `Value`. The constructor is private, so an object always holds a checked value. A subclass has only its
own rules: how to normalize and what can be wrong. The Laravel rules only translate the result of `check`.

**Cost.** Inheritance. It stays small: the base class has no state except the string.
