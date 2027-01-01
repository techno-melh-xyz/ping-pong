import { describe, it, expect } from "vitest";
import { renderMoodleMarkdown } from "../../src/lib/MoodleLessons.js";

describe("Moodle lesson rendering", () => {
  it("supports the required interactive directives", () => {
    const source = "# Réseau\n:::sim\nurl=/sims/demo.btsim\n:::\n:::goal\nRelier deux PC\n:::\n:::tip Rappel\nUn ping\n:::\n:::quiz mc\nQuestion ?\n- [x] Oui\n- [ ] Non\n:::\n:::evaluate\nVérifier\n:::";
    const lesson = renderMoodleMarkdown(source);
    expect(lesson.sim).toEqual({url:"/sims/demo.btsim"});
    expect(lesson.bodyHtml).toContain("callout-goal");
    expect(lesson.bodyHtml).toContain("callout-tip");
    expect(lesson.bodyHtml).toContain('data-correct="true"');
    expect(lesson.bodyHtml).toContain('data-quiz-ids="quiz1"');
  });
  it("does not interpret raw HTML or remote simulation URLs", () => {
    expect(renderMoodleMarkdown("<img src=x onerror=alert(1)>").bodyHtml).not.toContain("<img");
    expect(()=>renderMoodleMarkdown(":::sim\nurl=https://example.com/a.btsim\n:::")).toThrow();
    expect(()=>renderMoodleMarkdown(":::quiz mc\n- [x] A\n- [x] B\n:::")).toThrow();
  });
});
