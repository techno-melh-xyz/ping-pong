// Snippet toolbar for Moodle's native Markdown source field.
(() => {
    const snippets = {
        sim: ":::sim\nurl=/sims/lesson-1.2.3.btsim\n:::",
        goal: ":::goal\nObjectif pédagogique\n:::",
        tip: ":::tip À retenir\nConseil\n:::",
        quiz: ":::quiz mc\nQuestion ?\n- [x] Bonne réponse\n- [ ] Autre réponse\n:::",
        evaluate: ":::evaluate\nVérifier les réponses\n:::"
    };
    document.addEventListener("click", event => {
        const button = event.target.closest("[data-pingpong-insert]");
        if (!button) return;
        const snippet = snippets[button.dataset.pingpongInsert];
        const area = button.closest("form")?.querySelector('textarea[name="markdown"]');
        if (!snippet || !area) return;
        area.setRangeText("\n\n" + snippet + "\n\n", area.selectionStart, area.selectionEnd, "end");
        area.focus();
        area.dispatchEvent(new Event("input", {bubbles:true}));
    });
})();
