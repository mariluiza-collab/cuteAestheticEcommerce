let existingCats = <?php echo json_encode(array_column($categories, 'name')); ?>;
let selectedTags = [];

const tagInput = document.getElementById("tagInput");
const tagBox = document.getElementById("tagBox");
const categoriesJson = document.getElementById("categoriesJson");

// adicionar tag
function addTag(name) {
    name = name.trim();
    if (!name || selectedTags.includes(name)) return;

    selectedTags.push(name);
    renderTags();
}

// remover tag
function removeTag(name) {
    selectedTags = selectedTags.filter(t => t !== name);
    renderTags();
}

// atualizar UI
function renderTags() {
    tagBox.querySelectorAll(".tag").forEach(t => t.remove());

    selectedTags.forEach(tag => {
        const tagEl = document.createElement("div");
        tagEl.classList.add("tag");
        tagEl.innerHTML = `
            ${tag}
            <span class="tag-remove" onclick="removeTag('${tag}')">×</span>
        `;
        tagBox.insertBefore(tagEl, tagInput);
    });

    // enviar para PHP
    categoriesJson.value = JSON.stringify(selectedTags);
}

// ouvir Enter
tagInput.addEventListener("keydown", (e) => {
    if (e.key === "Enter") {
        e.preventDefault();
        addTag(tagInput.value);
        tagInput.value = "";
    }
});

// autocomplete básico
tagInput.addEventListener("input", () => {
    let value = tagInput.value.toLowerCase();

    let match = existingCats.find(c => c.toLowerCase().startsWith(value));
    if (match) {
        tagInput.value = match;
        tagInput.setSelectionRange(value.length, match.length);
    }
});
