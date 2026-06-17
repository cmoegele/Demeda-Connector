const mapping = {
    course: 'Veranstaltung',
    group: 'Gruppe',
};

export default {
    data() {
        return {
            current: 0,
            total: 0,

            evtSource: null,
            showDetails: false,

            groups: {},
            groupCount: 0,
            courses: {},
            courseCount: 0,
            users: {},
            userCount: 0,

            currentPage: null,
            maxPages: null,

            logMax: 100,

            durations: [],

            done: false,
        };
    },
    computed: {
        percentage() {
            if (this.total === 0) {
                return 0;
            }
            return this.current / this.total * 100;
        },
        eta() {
            if (this.durations.length === 0) {
                return null;
            }

            const avg = this.durations.reduce((acc, c) => acc +c, 0) / this.durations.length;

            const etaMS = Math.floor((this.maxPages - this.currentPage) * avg / 1000);

            let result = [];

            const seconds = etaMS % 60;
            const minutes = Math.floor(etaMS / 60) % 60;
            const hours = Math.floor(etaMS / (60 * 60)) % 24;
            const days = Math.floor(etaMS / (60 * 60 * 24));

            if (days > 0) {
                return `${days} Tage`;
            }

            const pad = (i) => ('0' + i).slice(-2);

            return `${hours}:${pad(minutes)}:${pad(seconds)}`;
        }
    },
    methods: {
        addUserInfo(user, type, additional = null) {
            if (this.users[user.id] === undefined) {
                this.users[user.id] = {
                    courses: 0,
                    groups: 0
                };
                this.userCount = Object.keys(this.users).length;
            }
            this.users[user.id][type] += 1;

            if (type === 'course' && this.courses[additional.id] === undefined) {
                this.courses[additional.id] = true;
                this.courseCount = Object.keys(this.courses).length;
            } else if (type === 'group' && this.groups[additional.name] === undefined) {
                this.groups[additional.name] = true;
                this.groupCount = Object.keys(this.groups).length;
            }

            if (this.showDetails && this.$refs.log) {
                const li = document.createElement('li');
                li.textContent = `${user.name}: ${mapping[type] ?? ''} ${additional?.name ?? '?'}`;

                this.$refs.log.prepend(li);

                this.$refs.log
                    .querySelectorAll(`li:nth-of-type(${this.logMax}) ~ li`)
                    .forEach(node => node.remove());
            }
        },
        start(page = 1) {
            this.stop(true);

            let currentUser = null;
            const start = new Date();

            const url = STUDIP.URLHelper.getURL(this.sseUrl, {page});

            this.evtSource = new EventSource(url);
            this.evtSource.addEventListener('pageinfo', (evt) => {
                const pageinfo = JSON.parse(evt.data);
                this.total = pageinfo.total * pageinfo.size;

                this.currentPage = pageinfo.page;
                this.maxPages = pageinfo.total;
            });
            this.evtSource.addEventListener('allocation', (evt) => {
                this.current += 1;

                currentUser = JSON.parse(evt.data);
            });
            this.evtSource.addEventListener('course', (evt) => {
                this.addUserInfo(currentUser, 'course', JSON.parse(evt.data));
            });
            this.evtSource.addEventListener('group', (evt) => {
                this.addUserInfo(currentUser, 'group', JSON.parse(evt.data));
            });
            this.evtSource.addEventListener('finish', (evt) => {
                this.stop(true);

                this.durations.push((new Date()) - start);
                this.durations = this.durations.slice(-10);

                if (this.currentPage < this.maxPages) {
                    this.start(this.currentPage + 1);
                } else {
                    this.currentPage = this.maxPages;
                    this.done = true;
                }
            });
        },
        stop(reset = false) {
            this.evtSource?.close();

            if (reset) {
                this.evtSource = null;
            }
        }
    },
    mounted() {
        this.start();
    }
}
