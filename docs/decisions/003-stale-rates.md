# 003. What to return when there is no fresh rate

**Problem.** BNM sets no rates on weekends and holidays, and its service can be down. These cases differ.

**Choice.**
- No rates for this day: go back up to 10 days. That rate is still in force, so it is a normal answer. `date` shows its day.
- BNM is down: return the last known rate from the cache, up to 10 days old, with `isStale = true`.
- BNM is down and the cache has nothing: throw `BnmUnavailable`. Never guess.
- Future day: only an exact match, otherwise `RatesNotPublished`.
- After a failure BNM is left alone for 60 seconds, so that a page does not wait for the timeout on every request.

**Rejected.** An exception instead of a stale rate: a shop would stop working because of a short outage.
A stale rate without a mark: the caller could not warn anyone.

**Cost.** The caller must look at `isStale`. Without a cache there is no last known rate.
