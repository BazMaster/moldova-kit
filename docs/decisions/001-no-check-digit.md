# 001. Do not verify the check digit of IDNP and IDNO

**Problem.** Both numbers end with a check digit. Other packages verify it with the weights 7, 3, 1.

**Options.**
1. Use the known algorithm from other packages.
2. Check only the format.

**Choice.** Option 2. The government decisions that define the numbers name the check digit but do not say how to
calculate it. We found no official text with the algorithm (see `docs/sources.md`).

**Cost.** A typo in one digit is not noticed. The README says so. If an official source appears, the check can be
added as a new reason of rejection.
