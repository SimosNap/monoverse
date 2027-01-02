# Monoverse Community Edition

[Italiano](README.md) · [Installation](docs/installation-nginx-php-fpm.en.md) · [Upgrading from beta 2](docs/upgrade-from-beta-2.en.md)

**Monoverse lets you build a website around your IRC channel**, the chat room where your community meets on SimosNap. Bring chat, articles, events and community discussions together on your own domain.

Members use the same SimosNap account for chat and the website. You can run the community without keeping a second list of registration emails and passwords.

## What kind of site can you build?

### An online radio station

Put the radio player next to the chat so listeners can tune in and talk to the host on the same page. Connect Icecast or AzuraCast. With AzuraCast, you can also show recently played tracks and take song requests.

### A group of friends or people who share a hobby

Chat in real time and leave messages on the community feed for people who come online later. A post is a **Ping** and a reply is a **Pong**. Planning a meetup? Share the date and location in **Events**.

### A developer community

Show the latest release and open pull requests from GitHub on your home page. When someone solves a problem in chat, post the question and its accepted answer in **AskVerse** so the next person can find it.

### A music community

Musicians can share an audio demo and ask for feedback. Your editors can publish interviews and reviews in **Chanzine**, the community magazine, and announce concerts and DJ sets in **Events**.

## Who handles registration?

**SimosNap handles registration, email verification and password recovery.** Existing members choose **Sign in with SimosNap**. New members [create their account on SimosNap](https://www.simosnap.org/register) and can use it across participating communities.

As a site owner, you can use SimosNap sign-in (OAuth) **without collecting or storing members’ registration emails or passwords**. You also avoid sending activation emails and handling password resets.

Your site keeps local profile data such as account identifiers, nicknames, aliases and avatar URLs, along with preferences and published content. Profiles start out private. Your site administrator account is local and separate.

## What can you manage from the admin panel?

Choose the home page, theme and menu items. For example, you can add a chat widget to the home page and hide the chat link in the menu. You can also view the member list, appoint moderators and enable Dogecoin tips. Readers can subscribe to RSS feeds for Chanzine and Pings.

## Getting started

To join an existing community, just open its website. To start your own, you’ll need three things.

- A domain with HTTPS and web hosting with PHP 8.2 or later. You can send the [technical requirements](docs/installation-nginx-php-fpm.en.md#requirements) to your hosting provider.
- An empty MySQL or MariaDB database to store the site’s content.
- An OAuth app created in your [SimosNap account](https://www.simosnap.org/account). It connects your site to members’ accounts. For the callback URL, use your domain followed by `/login/callback`.

**Already on beta 2?** Follow the [upgrade guide](docs/upgrade-from-beta-2.en.md). For a new site, follow these steps.

1. Choose a [release](https://github.com/SimosNap/monoverse/releases). To try the latest changes, open the [nightly build](https://github.com/SimosNap/monoverse/releases/tag/nightly) and look for **`monoverse-nightly.zip`** under **Assets**. This is a test build.
2. Unzip the package and copy the **contents** of the `monoverse/` folder into the domain’s empty web folder. If it’s called `public_html`, you should see `public_html/index.php`.
3. Open your domain over HTTPS. **The installer starts automatically.** Follow the prompts to connect the database and the SimosNap app and create your first administrator.
4. Add `/admin` to your site address, for example `https://example.com/admin`. Sign in and set your community name and IRC channel.

[Step-by-step guide for Nginx and PHP-FPM](docs/installation-nginx-php-fpm.en.md) · [Upgrading from beta 2 and restoring a backup](docs/upgrade-from-beta-2.en.md)

## License

Monoverse is free, open-source software distributed under the [GNU AGPL v3.0](LICENSE).
