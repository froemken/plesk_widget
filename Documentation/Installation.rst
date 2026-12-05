:navigation-title: Installation

..  _installation:

============
Installation
============

..  _installation-composer:

Install with Composer
=====================

If your TYPO3 installation runs in Composer mode, run the following commands:

..  code-block:: bash

    composer req stefanfroemken/plesk-widget
    vendor/bin/typo3 extension:setup --extension=plesk_widget

If you work with DDEV, run these commands:

..  code-block:: bash

    ddev composer req stefanfroemken/plesk-widget
    ddev exec vendor/bin/typo3 extension:setup --extension=plesk_widget

See also `Installing extensions, TYPO3 Getting started <https://docs.typo3.org/permalink/t3start:installing-extensions>`_.

..  _installation-classic:

Install in Classic Mode
=======================

On non-Composer TYPO3 installations, you can still install `plesk_widget`
via the Extension Manager:

..  rst-class:: bignums

1.  Log in

    Log in to the TYPO3 backend as an administrator or system maintainer.

2.  Open Extension Manager

    Click `Extensions` in the left menu to open the Extension Manager.

3.  Update Extensions

    Choose `Get Extensions` from the upper select box and click `Update now`
    at the upper right.

4.  Install `plesk_widget`

    Use the search field to find `plesk_widget`. Select `plesk_widget` from
    the search results and click the cloud icon to install it.

..  _installation-next-step:

Next step
=========

:ref:`Configure plesk_widget <configuration>`.
