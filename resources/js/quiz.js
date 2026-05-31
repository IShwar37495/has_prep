document.addEventListener('alpine:init', () => {
    window.Alpine.data('quizPlayer', (config) => ({
        current: 0,
        answers: Object.fromEntries(config.questionIds.map((id) => [id, null])),
        visited: { 0: true },
        error: null,
        total: config.questionIds.length,
        setCurrent(i) {
            this.current = i;
            this.visited[i] = true;
            this.error = null;
        },
        next() {
            if (this.current < this.total - 1) {
                this.setCurrent(this.current + 1);
            }
        },
        prev() {
            if (this.current > 0) {
                this.setCurrent(this.current - 1);
            }
        },
        answeredCount() {
            return Object.values(this.answers).filter((v) => v !== null && v !== '').length;
        },
        buttonClass(i, qId) {
            const isCurrent = this.current === i;
            const answered = this.answers[qId] !== null && this.answers[qId] !== '';
            const visited = !!this.visited[i];
            const ring = isCurrent ? ' ring-2 ring-offset-1 ring-amber-500' : '';
            if (answered) {
                return 'bg-emerald-100 text-emerald-800 border-emerald-400 hover:bg-emerald-200' + ring;
            }
            if (visited) {
                return 'bg-amber-100 text-amber-800 border-amber-400 hover:bg-amber-200' + ring;
            }
            return 'bg-gray-100 text-gray-600 border-gray-300 hover:bg-gray-200' + ring;
        },
        trySubmit(event) {
            this.error = null;
            event.target.submit();
        },
    }));
});
