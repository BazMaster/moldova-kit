# 003. What to return when there is no fresh rate

**Problem.** BNM sets no new rates on weekends and holidays, some days have no rates yet, and the service can be down.

**Facts** (observed, see `docs/sources.md`). BNM itself answers for weekends and holidays with the rate in force.
It publishes a rate before its day begins, and answers 404 for a day without rates.

**Choice.**
- A published rate is final: it is saved for 30 days and not asked again.
- No answer for today or a past day: return the last known rate, up to 10 days old, with `isStale = true`.
- The cache has nothing suitable: throw `BnmUnavailable` or `RatesNotPublished`. Never guess.
- A future day never gets an earlier rate.
- After a failure the same day is not asked again for 60 seconds, so that a page does not wait for the timeout
  on every request. The pause is for one day only: one bad answer must not block the others.

**Rejected.** An exception instead of a stale rate: a shop would stop working because of a short outage.
A stale rate without a mark: the caller could not warn anyone. Searching earlier days ourselves: BNM already does it.

**Cost.** The caller must look at `isStale`. A later correction by BNM is not seen.
