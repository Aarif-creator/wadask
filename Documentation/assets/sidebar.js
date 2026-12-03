(() => {
    // Calculate base path by finding assets/sidebar.js script tag src
    const scriptTag = document.querySelector('script[src*="sidebar.js"]');
    const scriptSrc = scriptTag ? scriptTag.getAttribute('src') : '../assets/sidebar.js';
    // Count how many ../ are in the src to determine base
    const ups = (scriptSrc.match(/\.\.\//g) || []).length;
    const base = ups === 0 ? './' : '../'.repeat(ups);

    const navItems = [
        { type: 'link', href: 'index.html', target: 'sub-Documentations', label: 'Documentations' },
        { type: 'link', href: 'pages/required-web-version.html', target: 'sub-Prerequisites', label: 'Required Web Version' },
        { type: 'group', label: 'Introduction' },
        { type: 'link', href: 'pages/introduction.html', target: 'sub-Introduction', label: 'Introduction' },
        { type: 'link', href: 'pages/key-features.html', target: 'sub-KeyFeatures', label: 'Key Features' },
        { type: 'link', href: 'pages/flutter.html', target: 'sub-Flutter', label: 'Flutter' },
        { type: 'group', label: 'Installation' },
        { type: 'link', href: 'pages/installation/environment-setup.html', target: 'sub-EnvironmentSetup', label: 'Environment Setup' },
        { type: 'link', href: 'pages/installation/flutter-installation.html', target: 'sub-FlutterInstallation', label: 'Flutter Installation' },
        { type: 'group', label: 'Web Setup' },
        { type: 'link', href: 'pages/web-setup/server-requirements.html', target: 'sub-ServerRequirements', label: 'Server Requirements' },
        { type: 'link', href: 'pages/web-setup/web-installer.html', target: 'sub-WebInstaller', label: 'Web Installer Wizard' },
        { type: 'link', href: 'pages/web-setup/post-install.html', target: 'sub-PostInstall', label: 'Post-Install Setup' },
        { type: 'link', href: 'pages/web-setup/troubleshooting.html', target: 'sub-WebTroubleshooting', label: 'Troubleshooting' },
        { type: 'group', label: 'Project Setup' },
        { type: 'link', href: 'pages/app-setup/app-code-setup.html', target: 'sub-AppCodeSetup', label: 'App Code Setup' },
        { type: 'link', href: 'pages/app-setup/connect-backend.html', target: 'sub-ConnectBackend', label: 'Connect App to Backend' },
        { type: 'link', href: 'pages/app-setup/branding-customization.html', target: 'sub-BrandingCustomization', label: 'Branding Customization' },
        { type: 'link', href: 'pages/app-setup/firebase_setup.html', target: 'sub-FirebaseSetup', label: 'Firebase Setup' },
        { type: 'link', href: 'pages/app-setup/configuration.html', target: 'sub-Configuration', label: 'Configuration' },
        { type: 'link', href: 'pages/app-setup/ios-setup.html', target: 'sub-iOSSetup', label: 'iOS Setup Instructions' },
        { type: 'link', href: 'pages/app-setup/build-and-run-apk.html', target: 'sub-BuildAndRunApk', label: 'Build & Run APK' },
        { type: 'group', label: 'Developer Guide' },
        { type: 'link', href: 'pages/developer-guide/developer-guide.html', target: 'sub-DeveloperGuide', label: 'Developer Guide' },
        { type: 'link', href: 'pages/api/overview.html', target: 'sub-ApiOverview', label: 'API & Data Reference' },
        { type: 'link', href: 'pages/developer-guide/database-schema.html', target: 'sub-DatabaseSchema', label: 'Database Schema' },
        { type: 'link', href: 'pages/developer-guide/technical-reference.html', target: 'sub-TechnicalReference', label: 'Technical Reference' },
        { type: 'link', href: 'pages/developer-guide/third-party-integration.html', target: 'sub-ThirdPartyIntegration', label: 'How to Integrate Third-Party Services' },
        { type: 'link', href: 'pages/developer-guide/app-screenshots.html', target: 'sub-AppScreenshots', label: 'Annotated App Screenshots' },
        { type: 'link', href: 'pages/developer-guide/admin-dashboard.html', target: 'sub-AdminDashboard', label: 'Annotated Admin Screenshots' },
        { type: 'link', href: 'pages/developer-guide/annotated-diagrams.html', target: 'sub-AnnotatedDiagrams', label: 'Flow Diagrams' },
        { type: 'group', label: 'Publish Your App' },
        { type: 'link', href: 'pages/installation/requirements-to-publish-app.html', target: 'sub-RequirementsToPublishApp', label: 'Requirements to Publish App' },
        { type: 'link', href: 'pages/installation/pre-publish-checklist.html', target: 'sub-PrePublishChecklist', label: 'Pre-Publish Security Checklist' },
        { type: 'group', label: 'Troubleshooting' },
        { type: 'link', href: 'pages/faqs/troubleshooting.html', target: 'sub-Troubleshooting', label: 'Troubleshooting & FAQ' },
        { type: 'group', label: 'About' },
        { type: 'link', href: 'pages/faqs/disclaimer.html', target: 'sub-Disclaimer', label: 'Disclaimer' },
        { type: 'link', href: 'pages/faqs/regular-and-extended-licenses.html', target: 'sub-RegularExtendedLicenses', label: 'Regular & Extended Licenses' },
        { type: 'link', href: 'pages/faqs/support.html', target: 'sub-Support', label: 'Support' },
        { type: 'link', href: 'pages/faqs/source-and-credits.html', target: 'sub-SourceAndCredits', label: 'Source And Credits' },
        { type: 'link', href: 'pages/privacy-policy.html', target: 'sub-PrivacyPolicy', label: 'Privacy Policy' },
        { type: 'link', href: 'pages/faqs/conclusion.html', target: 'sub-Conclusion', label: 'Conclusion' },
    ];

    const ul = document.createElement('ul');
    ul.className = 'nav-list';

    navItems.forEach(item => {
        const li = document.createElement('li');
        li.className = 'nav-item';

        if (item.type === 'group') {
            const div = document.createElement('div');
            div.className = 'nav-group-title';
            div.textContent = item.label;
            li.appendChild(div);
        } else {
            const a = document.createElement('a');
            a.href = base + item.href;
            a.className = 'nav-link';
            a.setAttribute('data-target', item.target);
            const span = document.createElement('span');
            span.textContent = item.label;
            a.appendChild(span);
            li.appendChild(a);
        }

        ul.appendChild(li);
    });

    const nav = document.createElement('nav');
    nav.className = 'sidebar-nav';
    nav.appendChild(ul);

    const sidebar = document.querySelector('.sidebar');
    if (sidebar) {
        sidebar.innerHTML = '';
        sidebar.appendChild(nav);
    }

    /* --- Mobile off-canvas menu: hamburger + overlay --- */
    const headerLeft = document.querySelector('.header-left');
    if (headerLeft && !document.querySelector('.mobile-menu-toggle')) {
        const toggle = document.createElement('button');
        toggle.className = 'mobile-menu-toggle';
        toggle.setAttribute('aria-label', 'Toggle menu');
        toggle.innerHTML = '<span></span>';

        const overlay = document.createElement('div');
        overlay.className = 'sidebar-overlay';

        const closeMenu = () => document.body.classList.remove('sidebar-open');
        toggle.addEventListener('click', () => document.body.classList.toggle('sidebar-open'));
        overlay.addEventListener('click', closeMenu);

        // Close the menu after picking a nav link on mobile
        if (sidebar) {
            sidebar.addEventListener('click', (e) => {
                if (e.target.closest('.nav-link')) closeMenu();
            });
        }
        // Reset state when resizing back to desktop
        window.addEventListener('resize', () => {
            if (window.innerWidth > 768) closeMenu();
        });

        headerLeft.insertBefore(toggle, headerLeft.firstChild);
        document.body.appendChild(overlay);
    }
})();

