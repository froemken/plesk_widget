:navigation-title: Add Widget

..  _add-widget:

==========
Add widget
==========

..  rst-class:: bignums

1.  Visit the TYPO3 dashboard

    In most cases, you find it at the top of the left backend menu. If not, ask
    your administrator to activate the dashboard module for you.

2.  Click the + icon at the lower right

    ..  figure:: /Images/EmptyDashBoard.png
        :alt: Shows an empty dashboard with the add-button at lower right
        :class: with-shadow

        After opening the dashboard, you find the add-button for widgets at the
        lower right.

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
*   **Plesk Server Information**: Shows the server owner, internal and external
    IP addresses, and an auto-login button for the Plesk panel.
*   **Plesk PHP Settings**: Displays PHP settings for the domain configured on
    the selected Plesk server record.
*   **Plesk Subscription Limits**: Shows subscription limits and current
    resource usage.
*   **Plesk SSL Certificate**: Inspects the live TLS certificate status and
    expiration date of the configured domain.
*   **Plesk Domain Error Logs**: Lists recent domain error log entries from the
    Plesk REST API.
*   **Plesk Database**: Shows the active TYPO3 database size, table count, and
    database server version.
