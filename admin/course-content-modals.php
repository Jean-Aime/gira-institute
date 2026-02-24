<?php
require_once '../includes/session.php';
checkAdmin();
?>
<!-- Add Chapter Modal -->
<div id="addChapterModal" class="modal" style="display: none;">
    <div class="modal-content" style="max-width: 700px;">
        <div class="modal-header">
            <h3><i class="fas fa-folder-plus"></i> Add New Chapter</h3>
            <span class="close" onclick="closeModal('addChapterModal')">&times;</span>
        </div>
        <form method="POST">
            <div class="modal-body">
                <div class="form-group">
                    <label>Chapter Title *</label>
                    <input type="text" name="chapter_title" class="form-control" required 
                           placeholder="e.g., Introduction to Research Methodology">
                </div>
                <div class="form-group">
                    <label>Chapter Description</label>
                    <textarea name="chapter_description" class="form-control" rows="3" 
                              placeholder="Brief overview of what this chapter covers... (Optional)"></textarea>
                </div>
                <div class="form-group">
                    <label>Chapter Content</label>
                    <textarea name="chapter_content" class="form-control" rows="6" 
                              placeholder="Detailed content for this chapter... (You can edit this later in the rich text editor)"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('addChapterModal')">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button type="submit" name="add_chapter" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add Chapter
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Add Subheader Modal -->
<div id="addSubheaderModal" class="modal" style="display: none;">
    <div class="modal-content" style="max-width: 700px;">
        <div class="modal-header">
            <h3><i class="fas fa-file-alt"></i> Add New Section</h3>
            <span class="close" onclick="closeModal('addSubheaderModal')">&times;</span>
        </div>
        <form method="POST">
            <input type="hidden" name="chapter_id" id="subheader_chapter_id">
            <div class="modal-body">
                <div class="form-group">
                    <label>Section Title *</label>
                    <input type="text" name="subheader_title" class="form-control" required 
                           placeholder="e.g., What is Research?">
                </div>
                <div class="form-group">
                    <label>Section Content</label>
                    <textarea name="subheader_content" class="form-control" rows="8" 
                              placeholder="Detailed content for this section... (You can edit this later in the rich text editor)"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('addSubheaderModal')">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button type="submit" name="add_subheader" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add Section
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Title Modal -->
<div id="editTitleModal" class="modal" style="display: none;">
    <div class="modal-content" style="max-width: 500px;">
        <div class="modal-header">
            <h3 id="editTitleModalTitle">Edit Title</h3>
            <span class="close" onclick="closeModal('editTitleModal')">&times;</span>
        </div>
        <form method="POST">
            <input type="hidden" name="item_type" id="edit_item_type">
            <input type="hidden" name="item_id" id="edit_item_id">
            <div class="modal-body">
                <div class="form-group">
                    <label id="editTitleLabel">Title</label>
                    <input type="text" name="title" id="edit_title" class="form-control" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('editTitleModal')">Cancel</button>
                <button type="submit" name="update_title" class="btn btn-primary">Update Title</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Description Modal -->
<div id="editDescriptionModal" class="modal" style="display: none;">
    <div class="modal-content" style="max-width: 600px;">
        <div class="modal-header">
            <h3><i class="fas fa-align-left"></i> Edit Chapter Description</h3>
            <span class="close" onclick="closeModal('editDescriptionModal')">&times;</span>
        </div>
        <form method="POST">
            <input type="hidden" name="item_type" value="chapter">
            <input type="hidden" name="item_id" id="edit_desc_chapter_id">
            <div class="modal-body">
                <div class="form-group">
                    <label>Chapter Description</label>
                    <textarea name="description" id="edit_description" class="form-control" rows="4" 
                              placeholder="Brief overview of what this chapter covers..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('editDescriptionModal')">Cancel</button>
                <button type="submit" name="update_description" class="btn btn-primary">Update Description</button>
            </div>
        </form>
    </div>
</div>