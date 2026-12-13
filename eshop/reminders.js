(() => {
    const dialog = document.getElementById('reminders');
    const send = dialog.querySelector('#sendReminders');
    const close = dialog.querySelector('#closeReminders');
    const status = dialog.querySelector('[role=status]');
    const rows = dialog.querySelectorAll('li[data-id]');
    let running = false, stop = false;

    function dismiss() {
        if (running) {
            stop = true;
            close.disabled = true;
            close.textContent = 'Zastavujem…';
        } else if (send.disabled) {
            location.reload();
        } else {
            dialog.close();
        }
    }
    close.onclick = dismiss;
    dialog.oncancel = event => {
        event.preventDefault();
        dismiss();
    };
    send.onclick = async () => {
        running = true;
        send.disabled = true;
        close.textContent = 'Zastaviť';
        const labels = {sent:'Odoslaná', skipped:'Preskočená', failed:'Neodoslaná'};
        const counts = {sent:0, skipped:0, failed:0};
        let done = 0;
        for (const row of rows) {
            if (stop) break;
            const label = row.querySelector('b');
            label.textContent = 'Odosielam…';
            status.textContent = 'Odosielam '+(done+1)+' z '+rows.length;
            try {
                const response = await fetch('admin.php?page=orders', {
                    method:'POST',
                    body:new URLSearchParams({
                        action:'bulk_remind', id:row.dataset.id,
                        csrf:dialog.querySelector('[name=csrf]').value
                    })
                });
                if (!response.ok) throw new Error();
                const result = await response.json();
                if (!Object.hasOwn(labels,result)) throw new Error();
                label.textContent = labels[result];
                counts[result]++;
                done++;
            } catch {
                label.textContent = 'Výsledok neznámy. Skontrolujte objednávku.';
                stop = true;
            }
        }
        running = false;
        status.textContent = (stop?'Zastavené. ':'Hotovo. ')+
            'Spracované: '+done+' z '+rows.length+' · Odoslané: '+counts.sent+
            ' · Preskočené: '+counts.skipped+' · Neodoslané: '+counts.failed;
        close.disabled = false;
        close.textContent = 'Zavrieť a obnoviť zoznam';
    };
})();
