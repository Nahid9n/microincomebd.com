import { Offcanvas } from 'bootstrap';
import { createIcons, CirclePlus, UserCog, LogOut, LayoutDashboard, Briefcase, Users, Tags, ShieldCheck, Percent, Menu, Send, Clock, CircleCheck, CircleX, RefreshCw, FilePen, FilePlus, Search, MapPin, ExternalLink, Keyboard, Smartphone, MonitorCheck, ClipboardList, Languages, PenTool, ListChecks, Banknote, ClipboardCheck, CreditCard, Wallet, Gavel } from 'lucide';

const icons = { CirclePlus, UserCog, LogOut, LayoutDashboard, Briefcase, Users, Tags, ShieldCheck, Percent, Menu, Send, Clock, CircleCheck, CircleX, RefreshCw, FilePen, FilePlus, Search, MapPin, ExternalLink, Keyboard, Smartphone, MonitorCheck, ClipboardList, Languages, PenTool, ListChecks, Banknote, ClipboardCheck, CreditCard, Wallet, Gavel };
createIcons({ icons });

document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    });
});

document.querySelectorAll('[data-copy]').forEach((button) => {
    button.addEventListener('click', async () => {
        const input = button.previousElementSibling;
        try {
            await navigator.clipboard.writeText(button.dataset.copy);
            button.textContent = 'Copied';
        } catch {
            input.select(); // clipboard needs https or localhost
        }
    });
});

// Job details slide in from the side. Without JavaScript the link opens the full page.
const drawer = document.getElementById('jobDrawer');
if (drawer) {
    const body = drawer.querySelector('[data-drawer-body]');
    let latest = 0;

    document.querySelectorAll('[data-job]').forEach((link) => {
        link.addEventListener('click', async (event) => {
            if (event.ctrlKey || event.metaKey || event.shiftKey) return;
            event.preventDefault();

            const request = ++latest;
            body.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading</span></div></div>';
            Offcanvas.getOrCreateInstance(drawer).show();

            const response = await fetch(`${link.href}?drawer=1`).catch(() => null);
            if (request !== latest) return; // a newer job was clicked
            if (!response?.ok || response.redirected) {
                window.location.href = link.href;
                return;
            }
            body.innerHTML = await response.text();
            createIcons({ icons });
        });
    });
}
