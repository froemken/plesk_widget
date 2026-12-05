:navigation-title: Add Widget

..  _add-widget:

==========
Add widget
==========

..  rst-class:: bignums

1.  Visit the TYPO3 dashboard

    In most cases, you will find it at the top of the left backend menu. If
    not, ask your administrator to activate the dashboard module for you.

2.  Click the + icon at the lower right

    ..  figure:: /Images/EmptyDashBoard.png
        :alt: Shows an empty dashboard with the add-button at lower right
        :class: with-shadow

        After opening the dashboard, you will find the add button for widgets
        at the lower right.

3.  Switch to section :guilabel:`Plesk`

    Select the :guilabel:`Plesk` category from the left sidebar. On older TYPO3
    versions, this section was displayed as a tab above the widget selector
    area.

4.  Choose one of the Plesk widgets

    ..  figure:: /Images/AddPleskWidgets.png
        :alt: Shows some panels with selectable widgets. Plesk widgets are
        highlighted
        :class: with-shadow

        Choose one of the Plesk widgets to add it to your dashboard.


..  _add-widget-preset:

Plesk dashboard preset
======================

The extension registers a :guilabel:`Plesk` dashboard preset
(`Configuration/Backend/DashboardPresets.php`). When you create a new dashboard
in the TYPO3 backend, selecting this preset adds all seven Plesk widgets at
once.


..  _add-widget-available:

Available widgets
=================

*   **Plesk Webspace**: Displays a doughnut chart of used and available disk
    space in %, MB, or GB.
*   **Plesk Server Information**: Shows the Plesk server host, server owner,
    TYPO3 public IP address, and an auto-login button for admin users.
*   **Plesk PHP Settings**: Displays PHP settings for the domain configured on
    the selected Plesk server record.
*   **Plesk Subscription Limits**: Shows subscription limits and current usage
    for `Sites`, `Subdomains`, `Databases`, `Mailboxes`, and `Traffic` with
    progress bars and `Unlimited` support.
*   **Plesk SSL Certificate**: Inspects the live TLS certificate on port 443 for
    the configured domain and displays status badges (`badge-success` > 30 days,
    `badge-warning` 8 to 30 days, `badge-danger` <= 7 days), expiration date,
    and issuer.
*   **Plesk Domain Error Logs**: Reads the last 5 lines (`tail -n 5`) of
    `error_log` for Apache and PHP-FPM (HTTP/HTTPS) via
    `POST /api/v2/domains/{id}/exec`.
*   **Plesk Database**: Shows the `Database` name, MySQL/MariaDB version, table
    count, data size, index size, and total size, plus an info notice on
    non-MySQL/MariaDB platforms. Requires no `pleskServer` setting or
    credentials.
