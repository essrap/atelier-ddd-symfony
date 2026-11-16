# Writing and reading (CQRS)

Since episode 20 (ADR 0014). Each context sorts its use cases in two folders; Deptrac keeps them apart.

```
                 writing                                     reading
         Application/Command/                        Application/Query/
   BookSlot, OpenBookingCalendar                AvailableListings (episode 23)
                 |                                           |
                 v                                           v
   Domain: aggregates and repositories          its own read model, plain SQL
   (BookingCalendar, BookingCalendars)          (never an aggregate, never a repository)
                 |                                           ^
                 v                                           |
            write tables  -- events (episodes 24 and 25) -->  read tables
```

The three levels, climbed only when a need asks for it:

1. separate classes, same tables (episode 20);
2. read models shaped for a screen, in plain SQL (episode 23, ADR 0017: `AvailableListings`);
3. read models fed by events, in their own tables, possibly asynchronous (episode 24, ADR 0018: the listing schedule; episode 25, ADR 0019: handled by a worker, a few seconds late).
