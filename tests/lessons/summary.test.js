import { describe, it, expect } from "vitest";
import { summaryOrder } from "../../lesson-summary.mjs";
const nodes = [{file:"01-a.md",num:[1]},{file:"01.1-b.md",num:[1,1]},{file:"01.2-c.md",num:[1,2]}];
describe("optional SUMMARY.md", () => {
    it("orders and excludes pages explicitly", () => {
        const {ordered,tree} = summaryOrder("# Sommaire\n- [A](01-a.md)\n  - [C](01.2-c.md)",nodes);
        expect(ordered.map(n=>n.file)).toEqual(["01-a.md","01.2-c.md"]);
        expect(tree[0].children[0].file).toBe("01.2-c.md");
    });
    it("rejects duplicate and wrong parent entries", () => {
        expect(()=>summaryOrder("- [B](01.1-b.md)",nodes)).toThrow();
        expect(()=>summaryOrder("- [A](01-a.md)\n- [A](01-a.md)",nodes)).toThrow();
    });
});
