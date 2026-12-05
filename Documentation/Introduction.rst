:navigation-title: Introduction

..  _introduction:

============
Introduction
============

..  _what-it-does:

What does it do? And for whom?
==============================

This extension provides widgets for the TYPO3 dashboard, giving you a quick
overview of your Plesk system.

It is aimed at administrators, developers, and TYPO3 integrators who manage
Plesk-hosted websites. It can also serve as a monitoring tool for Plesk
parameters, even if the TYPO3 installation itself is not hosted on
a Plesk server.

The extension includes seven widgets for the TYPO3 dashboard to display server,
domain, and database metrics:

*   **Plesk Webspace**: Shows current disk usage in %, MB, or GB.
*   **Plesk Server Information**: Shows the Plesk server host, server owner,
    TYPO3 public IP address, and an auto-login button to the Plesk panel for
    admin users. On failure, the button links to the Plesk login screen. After
    authentication with the encrypted Plesk API Secret Key (`token`), the
    extension generates an auto-login link via the Plesk API.
*   **Plesk PHP Settings**: Shows PHP configuration values for the configured
    domain.
*   **Plesk Subscription Limits**: Shows subscription limits and current usage
    for `Sites`, `Subdomains`, `Databases`, `Mailboxes`, and `Traffic` with
    progress bars and `Unlimited` support.
*   **Plesk SSL Certificate**: Performs a live TLS certificate check on port
    443 for the configured domain and shows status badges (`badge-success` > 30
    days, `badge-warning` 8 to 30 days, `badge-danger` <= 7 days), expiration
    date, and issuer.
*   **Plesk Domain Error Logs**: Shows the last 5 lines (`tail -n 5`) of
    `error_log` for Apache and PHP-FPM (HTTP/HTTPS) via
    `POST /api/v2/domains/{id}/exec`.
*   **Plesk Database**: Shows the `Database` name, MySQL/MariaDB version, table
    count, data size, index size, and total size read directly from TYPO3's
    `ConnectionPool` without requiring a `pleskServer` setting or credentials.
    On non-MySQL/MariaDB platforms, it displays an info notice.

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

    This widget shows the Plesk server host, the server owner, the TYPO3 public
    IP address, and a button with a direct login to your Plesk customer panel.
    On error, this button redirects you to the Plesk login form.

..  figure:: /Images/PleskPhpSettings.png
    :alt: DashBoard Widget showing PHP settings of a specific domain
    :class: with-shadow

    This widget only works if you have configured a "domain" in the Plesk
    Server record. If set, you will see PHP settings for the selected domain.

..  figure:: /Images/PleskSubscriptionLimits.png
    :alt: Dashboard widget showing Plesk subscription limits and usage
    :class: with-shadow

    This widget shows subscription limits and current usage for sites,
    subdomains, databases, mailboxes, and traffic, including Unlimited support.

..  figure:: /Images/PleskSslCertificate.png
    :alt: Dashboard widget showing SSL certificate status and expiration
    :class: with-shadow

    This widget shows the live TLS certificate status, remaining days,
    expiration date, and issuer for the configured domain.

..  figure:: /Images/PleskDomainErrorLogs.png
    :alt: Dashboard widget showing recent domain error log entries
    :class: with-shadow

    This widget shows the last five lines of the domain error_log for Apache
    and PHP-FPM (HTTP and HTTPS).

..  figure:: /Images/PleskDatabase.png
    :alt: Dashboard widget showing TYPO3 database size and version
    :class: with-shadow

    This widget shows the active TYPO3 database name, version, table count,
    and data, index, and total sizes.
