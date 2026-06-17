export default {
    data() {
        return {
            needle: '',
            searched: false,
            searchResults: [],
        }
    },
    computed: {
        sortedMembers() {
            return this.group.members.sort((a, b) => {
                return a.user.last_name.localeCompare(b.user.last_name)
                    || a.user.first_name.localeCompare(b.user.first_name);
            })
        }
    },
    methods: {
        addMember(user) {
            this.group.members.push({user});
        },
        getURLToUserProfile(user) {
            return STUDIP.URLHelper.getURL('dispatch.php/profile', {username: user.username}, true);
        },
        removeMember(member) {
            STUDIP.Dialog.confirm('Soll diese Person wirklich entfernt werden?').done(() => {
                this.group.members = this.group.members.filter(m => m !== member);
            });
        },
        resetSearch() {
            this.needle = '';
        }
    },
    watch: {
        needle(current) {
            if (current.length < 3) {
                this.searched = false;
                return;
            }

            const url = STUDIP.URLHelper.getURL(this.searchUrl, {
                q: current,
                excluded: this.group.members.map(member => member.user.id),
            })

            fetch(url)
                .then(response => response.json())
                .then((result) => {
                    this.searched = true;
                    this.searchResults = result;
                });
        }
    }
}
