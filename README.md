# Guard for Paymenter

Protects the accounts of your shop, looks at orders, and gives your customers their own data. By Bloxent, part of Zrzur.

<!-- cover -->
![Guard for Paymenter: strange orders, with the reasons in words](art/cover.png)
<!-- /cover -->

- **A code by letter** for a new browser or every time, for your team, for customers, or for whoever wants it. Until the code is right nobody is signed in at all, so there is no half open door.
- **Browsers we know**, with their place and time. Everybody can remove theirs. A new password makes all of them unknown.
- **Signing in by a link** in a letter, once, for fifteen minutes. The answer does not tell whether there is such an account.
- **Blocks** for a person, an e-mail address or domain, an IP address or network, or a country, with an end or without. Your team cannot be locked out.
- **Strange orders.** Nine signs with points: VPN, addresses that live for minutes, the same mailbox written another way, several accounts in one browser, failed payments and others. You see every reason. From a number you set, an order waits for you **before** anything is paid, and the customer hears from you when you allow it.
- **Orders you want to see first**, however good somebody looks: from a sum, with certain products, or the first one of everybody. You allow this one or all that come.
- **A number for support.** On the phone or in a chat anybody can say who they are. Their page shows a number for 30 minutes. Your team types it in under *Who is calling?* and knows. The customer sees that somebody looked.
- **Accounts nobody used** go by themselves after the months you choose. Only when there is no order, bill, ticket, credit or anything of another extension, and only after a letter and 14 days to come back.
- **Data to take along.** One file with everything the shop knows about a person.
- **Deleting an account**, after some days in which they can change their mind. Name, address, messages, files and letters go. Bills stay with what is printed on them.
- Seven languages, and it looks like your theme. With Bloxent Roost it takes every design.

<!-- pictures -->
## In pictures

### Strange orders, with the reasons

Points for what is odd, in words. You decide, and nobody is locked out silently.

![Strange orders with points and reasons](art/page.webp)

### People protect themselves

A code by letter, the browsers that are known, all data in one file, and deleting the account.

![The page Protection and data](art/mine.webp)

### A number for support

On the phone or in a chat, this number shows that the account is theirs. Your team types it in and sees who it is.

![The number for support on the page of a customer](art/number.webp)

### Blocks

A person, a mailbox, a network or a country, for a time or for good.

![The list of blocks](art/blocks.webp)

### In Arabic and on a phone

<img src="art/arabic.webp" width="66%" alt="The same page in Arabic, from right to left"> <img src="art/phone.webp" width="26%" alt="The same page on a phone">

<!-- /pictures -->

## Put it in

<!-- way -->
The short way is one press on our page [Bloxent](https://github.com/bloxent/paymenter-bloxent), or `blx shop install guard` on the command line. By hand:
<!-- /way -->

1. Upload the file under *Extensions*, or unpack it into `extensions/Others/BloxentGuard`.
2. Turn on **Guard**. At first nothing is asked of anybody.
3. Send yourself a letter from Paymenter. Only when it arrives, ask your team for a code.

Tried with Paymenter 1.6.3.

## Good to know

- **Locked out?** `php artisan bxguard:open you@example.com` on the server prints a link that signs you in, once.
- When letters are turned off in Paymenter, no code is asked: nobody could come in.
- Passkeys, an app for codes, and signing in with Google or GitHub count as strong enough. No code is asked there.
- Codes go out at once, not through the queue, and stand in no log.
- **proxycheck.io** is off until you choose it. It then gets the IP addresses of people who make an account or order. Write that into your privacy policy. When it does not answer, nobody is refused. It was tried with answers made by us, not with a real key.
- The number for support is kept in a form nobody can read, and your team has 20 tries in ten minutes.
- The rules for a sum and for products look at what people put into their cart. Orders your team makes are never stopped.
- Points are a hint, not a proof. Many honest people use a VPN, and families share a computer.
- The cookie `bxguard` knows a browser again. It says nothing about the person and is only set when somebody signs in.
- How long bills and other papers must stay, and what else the law asks, differs from country to country. Ask somebody who knows yours.
- Copies of your database keep what was deleted here until they are deleted too.

## For other extensions

```php
Event::listen('bxguard.data', fn (User $user) => ['my_things' => [...]]);        // goes into the file
Event::listen('bxguard.forget', fn (User $user, string $mail) => ...);           // delete what you know, inside the same transaction
```

## Test it

`tests/run.sh <container>` runs all checks in a local Paymenter and undoes everything. Never on a shop with customers.
