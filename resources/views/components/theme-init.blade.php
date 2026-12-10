<script>
    (() => {
        let preference;
        try {
            preference = localStorage.getItem('toletkoi-color-scheme');
        } catch {
            return;
        }

        if (preference === 'light' || preference === 'dark') {
            document.querySelector('meta[name="color-scheme"]').content = preference;
        }
    })();
</script>
