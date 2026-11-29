# Managing users

**Summary.** The **Users** page lets you invite members, change roles, resend invitations, reset passwords, deactivate, and delete accounts.

**Who can use it:** the superadmin (`users.manage` permission).

## Steps

1. Open the **Users** menu, then fill in **Name**, **Email**, and **Role** under **Invite User**.
2. Select **Send Invitation**. The system emails a single-use link valid for 7 days; passwords are never sent by email.
3. Watch the **Status** column: **Active**, **Awaiting invitation**, or **Inactive**.
4. To edit a user, select **Edit** on that row, adjust **Name**, **Email**, or **Role**, then select **Save changes**.
5. To resend an expired link, select **Resend invitation** and confirm. The old link stops working immediately.
6. To issue a new password, select **Reset password** and confirm. The temporary password is shown once on this page and must be changed at sign-in.
7. To remove access without deleting data, select **Deactivate** and confirm. The user is signed out at once and cannot sign in until reactivated.

## Expected result

New members receive their invitation, role changes take effect as soon as they are saved, and deactivated accounts lose access without losing case history.

## Common problems

- **Symptom:** the system rejects a change. **Solution:** the last superadmin cannot be demoted, deactivated, or deleted. Promote another superadmin first.
- **Symptom:** you cannot deactivate or delete your own account. **Solution:** ask another superadmin to do it.
- **Symptom:** a user says the invitation expired. **Solution:** resend the invitation; the old link is cancelled automatically.
- **Symptom:** the email is already taken. **Solution:** choose another address; one address belongs to one account only.

## See also

- [Reading the audit log](guide:audit-log)
- [Getting started: sign in and tour the panel](guide:memulai)
- [Help and support](guide:bantuan)
