:navigation-title: FAQ

..  _faq:

================================
Frequently Asked Questions (FAQ)
================================

..  accordion::
    :name: faq

    ..  accordion-item:: Which Plesk versions are supported?
        :name: plesk-obsidian
        :header-level: 2

        I only have access to a Plesk Obsidian server, so I cannot verify
        whether this extension works on other Plesk versions. Automatic Secret
        Key generation and `Plesk Domain Error Logs` require Plesk Obsidian
        18.0.79 or newer with the *Ability to use REST API* permission enabled.


    ..  accordion-item:: I cannot find any Plesk widgets
        :name: missing-widgets
        :header-level: 2

        As a non-admin TYPO3 backend user, your administrator might not have
        granted you access rights to add these dashboard widgets. Please ask
        your administrator to add the missing permissions.

    ..  accordion-item:: Are Plesk username and password stored in the database?
        :name: help
        :header-level: 2

        No. The `username` and `password` fields are non-persistent backend form
        fields. When both are provided on save, `DataHandlerHook` requests a
        Plesk API Secret Key via `POST /api/v2/auth/keys` and stores it
        encrypted in `token` using TYPO3's `CipherService` (XChaCha20-Poly1305).
        Alternatively, you can request an API token from your hosting provider
        and enter it directly into the `token` field.
