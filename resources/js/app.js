const pad = (number) => String(number).padStart(2, '0');

document.addEventListener('alpine:init', () => {
    window.Alpine.data('trendChart', (count) => ({
        active: null,

        position(index) {
            return count === 1 ? 50 : (index / (count - 1)) * 100;
        },

        point(event) {
            const plot = this.$refs.plot.getBoundingClientRect();
            const index = Math.round(((event.clientX - plot.left) / plot.width) * (count - 1));
            this.active = Math.min(Math.max(index, 0), count - 1);
        },

        step(change) {
            this.active = Math.min(Math.max((this.active ?? (change > 0 ? -1 : count)) + change, 0), count - 1);
        },
    }));

    // A date picker that shows Buddhist years. Its value stays an ISO date with the Gregorian year.
    window.Alpine.data('thaiDateInput', (value) => ({
        value,
        year: new Date().getFullYear(),
        month: new Date().getMonth() + 1,
        months: [
            'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน',
            'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม',
        ],

        get text() {
            if (!this.value) {
                return 'เลือกวันที่';
            }

            const [year, month, day] = this.value.split('-');

            return `${day}/${month}/${Number(year) + 543}`;
        },

        get years() {
            const current = new Date().getFullYear();
            const first = Math.min(current - 5, this.year);
            const last = Math.max(current + 2, this.year);

            return Array.from({ length: last - first + 1 }, (_, index) => first + index);
        },

        get blanks() {
            return new Date(this.year, this.month - 1, 1).getDay();
        },

        get days() {
            return new Date(this.year, this.month, 0).getDate();
        },

        iso(day) {
            return `${this.year}-${pad(this.month)}-${pad(day)}`;
        },

        open() {
            if (this.value) {
                [this.year, this.month] = this.value.split('-').map(Number);
            }

            this.$refs.panel.showPopover();
        },

        move(months) {
            const date = new Date(this.year, this.month - 1 + months, 1);
            this.year = date.getFullYear();
            this.month = date.getMonth() + 1;
        },

        pick(day) {
            this.value = this.iso(day);
            this.$refs.panel.hidePopover();
        },
    }));
});
