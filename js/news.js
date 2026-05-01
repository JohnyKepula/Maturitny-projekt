// novy segment sa prida na zaklade tlacidla "Pridat segment" v "Pridat novinku" formulari
function addSegment() {
    const container = document.getElementById('segmentContainer');
    const segIndex  = container.children.length;

    const segmentDiv = document.createElement('div');
    segmentDiv.className = 'segment';
    segmentDiv.innerHTML = `
        <h4>Segment ${segIndex + 1}</h4>
        <label>Text:</label>
        <textarea name="segment_text[]" required style="height:80px;"></textarea>

        <label>Tučný:</label>
        <input type="checkbox" name="segment_bold[${segIndex}]">

        <label>Kurzíva:</label>
        <input type="checkbox" name="segment_italic[${segIndex}]">

        <label>Veľkosť písma:</label>
        <select name="segment_font_size[]">
            <option value="12px">12px</option>
            <option value="14px">14px</option>
            <option value="16px" selected>16px</option>
            <option value="18px">18px</option>
            <option value="20px">20px</option>
            <option value="24px">24px</option>
        </select>

        <button type="button" class="remove-seg" onclick="this.parentNode.remove()">Odstrániť segment</button>
    `;
    container.appendChild(segmentDiv);
}

// viditelnost formulara "Pridat novinku" sa prepina na zaklade tlacidla "Pridat novinku"
function toggleAddForm() {
    const addNewsForm = document.getElementById('addNewsForm');
    if (!addNewsForm) return;
    addNewsForm.style.display = (addNewsForm.style.display === 'none' || addNewsForm.style.display === '') 
                                ? 'block' 
                                : 'none';
}

// pridanie segmentu do formulara "Upravit novinku"
function addEditSegment(btn) {
    const form       = btn.parentNode;
    const container  = form.querySelector('.editSegmentContainer');
    const segIndex   = container.children.length;

    const segmentDiv = document.createElement('div');
    segmentDiv.className = 'segment';
    segmentDiv.innerHTML = `
        <h4>Segment ${segIndex + 1}</h4>
        <label>Text:</label>
        <textarea name="segment_text[]" required style="height:80px;"></textarea>

        <label>Tučný:</label>
        <input type="checkbox" name="segment_bold[${segIndex}]">

        <label>Kurzíva:</label>
        <input type="checkbox" name="segment_italic[${segIndex}]">

        <label>Veľkosť písma:</label>
        <select name="segment_font_size[]">
            <option value="12px">12px</option>
            <option value="14px">14px</option>
            <option value="16px" selected>16px</option>
            <option value="18px">18px</option>
            <option value="20px">20px</option>
            <option value="24px">24px</option>
        </select>

        <button type="button" class="remove-seg" onclick="this.parentNode.remove()">Odstrániť segment</button>
    `;
    container.appendChild(segmentDiv);
}

// otvorenie/zatvorenie formulara "Upravit novinku"
function toggleEditForm(id) {
    const editForm = document.getElementById('editForm' + id);
    if (!editForm) return;
    editForm.style.display = (editForm.style.display === 'none' || editForm.style.display === '') 
                             ? 'block' 
                             : 'none';
}
