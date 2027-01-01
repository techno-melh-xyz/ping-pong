// Explicit, optional Markdown summary. The page title and chapter number
// still come from the lesson heading and filename. Summary controls order,
// inclusion and must preserve the filename-based hierarchy.
export function summaryOrder(source, lessons) {
  const available = new Map(lessons.map(node => [node.file, node]));
  const seen = new Set(), numbers = new Set(), tree = [], ordered = [], stack = [];
  for (const [index, raw] of source.split(/\r?\n/).entries()) {
    if (!raw.trim() || /^\s*#/.test(raw)) continue;
    const match = raw.match(/^( *)(?:- |\* )\[[^\]]+\]\(([^()]+\.md)\)\s*$/);
    if (!match || match[1].length % 2) throw new Error("SUMMARY.md: ligne invalide " + (index + 1));
    const depth = match[1].length / 2, file = match[2], item = available.get(file);
    if (!item || seen.has(file) || !item.num || item.num.length !== depth + 1 || depth > stack.length) throw new Error("SUMMARY.md: fichier, doublon ou niveau invalide: " + file);
    const key = item.num.join(".");
    if (numbers.has(key)) throw new Error("SUMMARY.md: numéro en double: " + key);
    const parent = stack[depth - 1];
    if (depth && (!parent || item.num.slice(0,-1).join(".") !== parent.num.join("."))) throw new Error("SUMMARY.md: parent incorrect: " + file);
    const node = {...item, children: []};
    (depth ? parent.children : tree).push(node);
    ordered.push(node);
    seen.add(file);
    numbers.add(key);
    stack.length = depth;
    stack.push(node);
  }
  if (!ordered.length) throw new Error("SUMMARY.md: aucun cours");
  return {tree, ordered};
}
