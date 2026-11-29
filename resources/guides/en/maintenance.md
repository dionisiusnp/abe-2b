# Maintenance mode

**Summary.** Maintenance mode closes the panel to regular users during upkeep, while the superadmin can still sign in to switch it off.

**Who can use it:** the superadmin (`settings.manage` permission).

## Steps

1. Open **Settings** and choose the **Maintenance** tab.
2. Under **Service status**, tick **Enable maintenance mode**.
3. Fill in **Message for users** if needed, up to 500 characters. When empty, the default message is used.
4. Select **Save status**. No confirmation page appears, but the change applies from the next request.
5. Make sure you can still open the panel. The superadmin always bypasses the block.
6. To restore access, open the same tab, clear **Enable maintenance mode**, then select **Save status**.
7. Tell users through another channel if the upkeep takes a long time.

## Expected result

Non-superadmin users see the maintenance page with your message. Legal pages and the sign-out button stay reachable so they can read the documents and leave cleanly.

## Common problems

- **Symptom:** users report they cannot sign in. **Solution:** confirm maintenance mode is intentional. The superadmin is unaffected, so turn the mode off from the superadmin account.
- **Symptom:** the custom message does not appear. **Solution:** save again after filling the message field; an empty field means the default message.
- **Symptom:** the change is not visible right away. **Solution:** reload the page; the maintenance value is read from the settings cache refreshed on save.

## See also

- [Reading the audit log](guide:audit-log)
- [Managing users](guide:pengguna)
- [Help and support](guide:bantuan)
