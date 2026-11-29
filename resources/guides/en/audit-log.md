# Reading the audit log

**Summary.** The audit log records sensitive actions with the actor, time, and change details. This page is read-only; records cannot be edited or deleted.

**Who can use it:** the superadmin (`settings.manage` permission).

## Steps

1. Open **Settings** and choose the **Audit Log** tab.
2. Enter a description or log type in **Search**, for example case creation or a settings change.
3. Pick a **Log type** in the filter to narrow the results, then select **Apply filter**.
4. Read the **Time**, **Type**, **Action**, **Actor**, and **Details** columns. Times use your chosen display time zone.
5. Expand **Details** to see key-value change pairs. Secret values such as API keys and passwords are never recorded.
6. Use the pagination below the table to reach older records, 25 rows per page.

## Expected result

You find the trail of the action you were looking for with the actor name and time. Records stay intact; the audit log offers no delete or edit button.

## Common problems

- **Symptom:** the table is empty. **Solution:** loosen the **Log type** filter to **All types** and clear the search term.
- **Symptom:** the newest action is missing. **Solution:** the table is newest first on the first page; check the active filters.
- **Symptom:** change values are hidden. **Solution:** only changed fields are recorded. Secret fields are deliberately never logged.

## See also

- [LLM integration (optional AI)](guide:integrasi-llm)
- [Managing users](guide:pengguna)
- [Help and support](guide:bantuan)
