const editor = document.querySelector("[data-seo-editor]");

if (editor) {
  const values = editor.elements;
  const title = editor.querySelector("[data-result-title]");
  const description = editor.querySelector("[data-result-description]");
  const url = editor.querySelector("[data-result-url]");
  const origin = editor.dataset.origin;

  editor.addEventListener("input", () => {
    const titleText = values.title.value.trim();
    title.textContent =
      values.seo_title.value.trim() ||
      (titleText ? titleText + " | NOVENTIS PSA" : "Tytuł strony");
    description.textContent =
      values.seo_description.value.trim() ||
      values.intro.value.trim() ||
      "Opis strony";
    const canonical = values.canonical.value.trim();
    const slug = values.slug.value.trim();
    const path =
      values.kind.value === "strony"
        ? slug === "start"
          ? "/"
          : "/" + slug
        : "/" + values.kind.value + "/" + slug;
    url.textContent =
      canonical && !canonical.startsWith("/")
        ? canonical
        : origin + (canonical || path);
  });
}
