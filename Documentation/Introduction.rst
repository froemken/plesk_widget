:navigation-title: Introduction

..  _introduction:

============
Introduction
============

..  _what-it-does:

What does it do? And for whom?
==============================

This extension provides useful widgets for the TYPO3 Dashboard, offering a
quick overview of various information from your Plesk system.

It's designed for administrators, developers, and TYPO3 integrators who manage
Plesk-hosted websites. It can also serve as a monitoring tool for Plesk
parameters, even if the TYPO3 installation itself is not hosted on
a Plesk server.

The extension delivers seven widgets for the TYPO3 dashboard to display server,
domain, and database metrics:

*   **Plesk Webspace**: Shows current disk usage in %, MB, or GB.
*   **Plesk Server Information**: Shows the server owner, internal and external
    IP addresses, and an auto-login button to the Plesk panel. On failure, the
    button links to the Plesk login screen. After authentication with the
    encrypted Plesk API Secret Key (`token`), the extension generates an
    auto-login link via the Plesk API.
*   **Plesk PHP Settings**: Shows PHP configuration values for the configured
    domain.
*   **Plesk Subscription Limits**: Shows subscription limits and current usage.
*   **Plesk SSL Certificate**: Shows live TLS certificate status and expiration
    date for the configured domain.
*   **Plesk Domain Error Logs**: Shows recent domain error log entries from the
    Plesk REST API.
*   **Plesk Database**: Shows the active TYPO3 database size, table count, and
    server version read directly from TYPO3's `ConnectionPool` without
    requiring a Plesk server connection.

..  _requirements:

Requirements
============

..  important::

    Automatic Secret Key generation via `username` and `password`
    (`POST /api/v2/auth/keys`) requires **Plesk Obsidian 18.0.79 or newer**
    and the *Ability to use REST API* permission enabled for the customer
    account.

    If the Plesk server runs an older version or the REST API permission is
    disabled, request an API token from your hosting provider and enter it
    manually into the `token` field.

..  _screenshots:

Screenshots
===========

..  figure:: /Images/PleskWebspace.png
    :alt: DashBoard Widget showing free and used webspace
    :class: with-shadow

    This widget shows a doughnut chart about your free and used webspace.

..  figure:: /Images/PleskServerInformation.png
    :alt: DashBoard Widget showing server information
    :class: with-shadow

    This widget shows the registered user, some ip addresses, and a button
    with a direct login to your plesk customer panel. On error, this button
    will redirect you to the plesk login form.

..  figure:: /Images/PleskPhpSettings.png
    :alt: DashBoard Widget showing PHP settings of a specific domain
    :class: with-shadow

    This widget will only work, if you have configured a "domain" in extension
    settings. If set, you will see some interesting PHP settings of the
    selected domain.
