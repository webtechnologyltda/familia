export default function registrationCepInput() {
    let input;
    let statePath;
    let lastRequestedCep;

    return {
        cepLookupPending: false,

        init() {
            input = this.$el.querySelector('input');
            statePath = this.$el.dataset.cepStatePath;
        },

        async lookupCep(manual = false) {
            if (this.cepLookupPending || input.disabled || input.readOnly) return;

            const cep = input.value;
            if (!/^\d{5}-\d{3}$/.test(cep)) {
                lastRequestedCep = undefined;
                if (manual) input.reportValidity();

                return;
            }

            if (!manual && cep === lastRequestedCep) return;

            lastRequestedCep = cep;
            this.cepLookupPending = true;

            try {
                // An explicit Livewire update also lets the user retry the same CEP.
                await this.$wire.$set(statePath, cep);
            } finally {
                this.cepLookupPending = false;
            }
        },
    };
}
