<template>
  <div class="container-fluid drive-container p-4" @click="closeAllDropdowns">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3 pb-3 border-bottom">
      <button v-if="currentFolderId" class="btn btn-back-folder" @click.stop="goBack">
        <i class="ti ti-arrow-left me-1"></i> Back
      </button>

      <div class="search-wrapper flex-grow-1" style="max-width: 600px;">
        <i class="ti ti-search search-icon"></i>
        <input v-model="searchQuery" type="text" placeholder="Search shared folders/files..." class="form-control search-input" />
      </div>
    </div>

    <div class="breadcrumb-drive mb-3">
      <span class="breadcrumb-link breadcrumbHover" @click.stop="goRoot">Shared with me</span>
      <span v-for="folder in folderStack" :key="folder.id">
        <span class="mx-1"><i style="font-size: 18px;" class="fas fa-angle-right"></i></span>
        <span class="breadcrumbHover" @click.stop="enterFolder(folder)">{{ folder.name }}</span>
      </span>
    </div>

    <div class="drive-table-wrapper">
      <div v-if="loading" class="text-center py-5 my-5">
        <div class="spinner-border text-primary" role="status"></div>
        <p class="text-muted mt-2 small">Loading shared items...</p>
      </div>

      <table v-else class="drive-table">
        <thead>
          <tr>
            <th>Name</th>
            <th>Owner (Shared By)</th>
            <th>Date modified</th>
            <th>File size</th>
            <th class="text-end"><i class="ti ti-menu-2"></i></th>
          </tr>
        </thead>

        <tbody>
          <tr v-for="folder in filteredSharedFolders" :key="'folder-' + folder.id">
            <td class="name-cell" @click.stop="enterFolder(folder)">
              <i class="ti ti-folder-filled folder-icon-table"></i>
              <div class="d-flex flex-column">
                <span>{{ folder.name }}</span>
              </div>
            </td>
            <td>{{ folder.owner?.name || 'Unknown' }}</td>
            <td>{{ formatDate(folder.updated_at) }}</td>
            <td>—</td>
            <td class="text-end position-relative">
              <div class="d-inline-flex gap-1 align-items-center">
                <button class="btn btn-sm text-primary p-1 me-2" @click.stop="downloadFolder(folder)" title="Quick Download">
                  <i class="ti ti-download fs-5"></i>
                </button>

                <button class="btn btn-sm btn-dots" @click.stop="toggleDropdown('folder-', folder.id)">
                  <i class="ti ti-dots-vertical"></i>
                </button>
              </div>

              <ul class="dropdown-menu dropdown-menu-end shadow-sm d-block" v-if="activeDropdown === 'folder-' + folder.id">
                <li><a class="dropdown-item" href="#" @click.prevent.stop="enterFolder(folder)"><i class="ti ti-folder-open me-2"></i> Open Folder</a></li>
                
                <li>
                  <a class="dropdown-item" href="#" @click.prevent.stop="checkAndOpenRenameModal(folder, 'folder')">
                    <i class="ti ti-edit me-2" :class="{ 'text-muted': folder.role !== 'editor' }"></i> 
                    <span :class="{ 'text-muted': folder.role !== 'editor' }">Rename</span>
                  </a>
                </li>
                <li>
                  <a class="dropdown-item" href="#" @click.prevent.stop="downloadFolder(folder)">
                    <i class="ti ti-download me-2"></i> Download Zip
                  </a>
                </li>
                <li><a class="dropdown-item" href="#" @click.prevent.stop="openDetailsModal(folder, 'folder')"><i class="ti ti-info-circle me-2"></i> View Details</a></li>
                
                <li><hr class="dropdown-divider"></li>
                <li>
                  <a class="dropdown-item text-danger" href="#" @click.prevent.stop="triggerTrashModal(folder, 'folder')">
                    <i class="ti ti-trash me-2"></i> Remove from Shared
                  </a>
                </li>
              </ul>
            </td>
          </tr>

          <tr v-for="file in filteredSharedFiles" :key="'file-' + file.id">
            <td class="name-cell" @click.stop="openPreview(file)">
              <i :class="getFileIcon(file)" class="file-icon-table"></i>
              <div class="d-flex flex-column">
                <span>{{ file.original_name || file.name }}</span>
              </div>
            </td>
            <td>{{ file.owner?.name || 'Unknown' }}</td>
            <td>{{ formatDate(file.updated_at) }}</td>
            <td>{{ formatSize(file.size) }}</td>
            <td class="text-end position-relative">
              <div class="d-inline-flex gap-1 align-items-center">
                <button class="btn btn-sm text-primary p-1 me-2" @click.stop="downloadFile(file)" title="Quick Download">
                  <i class="ti ti-download fs-5"></i>
                </button>

                <button class="btn btn-sm btn-dots" @click.stop="toggleDropdown('file-', file.id)">
                  <i class="ti ti-dots-vertical"></i>
                </button>
              </div>

              <ul class="dropdown-menu dropdown-menu-end shadow-sm d-block" v-if="activeDropdown === 'file-' + file.id">
                <li><a class="dropdown-item" href="#" @click.prevent.stop="openPreview(file)"><i class="ti ti-eye me-2"></i> Preview File</a></li>
                
                <li>
                  <a class="dropdown-item" href="#" @click.prevent.stop="checkAndOpenRenameModal(file, 'file')">
                    <i class="ti ti-edit me-2" :class="{ 'text-muted': file.role !== 'editor' }"></i> 
                    <span :class="{ 'text-muted': file.role !== 'editor' }">Rename</span>
                  </a>
                </li>
                <li>
                  <a class="dropdown-item" href="#" @click.prevent.stop="downloadFile(file)">
                    <i class="ti ti-download me-2"></i> Download File
                  </a>
                </li>
                <li><a class="dropdown-item" href="#" @click.prevent.stop="openDetailsModal(file, 'file')"><i class="ti ti-info-circle me-2"></i> View Details</a></li>
                
                <li><hr class="dropdown-divider"></li>
                <li>
                  <a class="dropdown-item text-danger" href="#" @click.prevent.stop="triggerTrashModal(file, 'file')">
                    <i class="ti ti-trash me-2"></i> Remove from Shared
                  </a>
                </li>
              </ul>
            </td>
          </tr>

          <tr v-if="!loading && !filteredSharedFolders.length && !filteredSharedFiles.length">
            <td colspan="5" class="text-center text-muted py-5">No shared folders or files found here</td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- 📝 Rename Modal -->
    <div v-if="showRenameModal" class="modal-backdrop-custom" @click.self="showRenameModal = false">
      <div class="modal-box shadow-lg animated scaleIn" @click.stop>
        <h5 class="modal-drive-title mb-3">Rename {{ selectedType }}</h5>
        <input v-model="renameName" type="text" class="form-control drive-modal-input mb-4" @keyup.enter="submitRename" ref="renameInput" />
        <div class="d-flex justify-content-end gap-2">
          <button class="btn btn-drive-text" @click="showRenameModal = false">Cancel</button>
          <button class="btn btn-drive-primary" @click="submitRename">OK</button>
        </div>
      </div>
    </div>

    <!-- 🗑️ Trash / Remove Link Modal -->
    <div v-if="showTrashModal" class="modal-backdrop-custom" @click.self="showTrashModal = false">
      <div class="modal-box shadow-lg animated scaleIn" style="width: 460px;" @click.stop>
        <div class="d-flex align-items-start gap-3">
          <div class="trash-icon-circle-wrapper">
            <i class="ti ti-trash-x text-danger fs-4"></i>
          </div>
          <div class="flex-grow-1">
            <h5 class="modal-drive-title mb-2" style="font-weight: 500; font-size: 17px;">Remove shared access?</h5>
            <p class="text-muted mb-0" style="font-size: 13.5px; line-height: 1.5;">
              You will lose access to <strong>"{{ selectedItemName }}"</strong>. 
              The original owner will still have full access, but this shortcut link will be removed from your list.
            </p>
          </div>
        </div>
        <div class="d-flex justify-content-end gap-2 mt-4">
          <button class="btn btn-drive-text text-secondary-custom" @click="showTrashModal = false">Cancel</button>
          <button class="btn btn-drive-danger" @click="submitMoveToTrash">Remove Link</button>
        </div>
      </div>
    </div>

    <!-- ℹ️ View Details Modal -->
    <div v-if="showDetailsModal" class="modal-backdrop-custom" @click.self="showDetailsModal = false">
      <div class="modal-box shadow-lg animated scaleIn" style="width: 500px; max-width: 95%;" @click.stop>
        <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
          <h5 class="modal-drive-title m-0 d-flex align-items-center gap-2" style="font-size: 18px;">
            <i class="ti ti-info-circle text-primary"></i> Item Details
          </h5>
          <button class="btn btn-sm text-muted p-1 fs-4" @click="showDetailsModal = false"><i class="ti ti-x"></i></button>
        </div>

        <div class="details-modal-body">
          <div class="text-center my-3">
            <i :class="selectedType === 'folder' ? 'ti ti-folder-filled text-warning' : getFileIcon(detailsItem)" style="font-size: 56px;"></i>
            <h6 class="mt-2 text-dark text-truncate px-3" style="font-size: 16px; font-weight: 500;">{{ selectedItemName }}</h6>
          </div>

          <table class="table table-sm table-borderless details-info-table mt-3">
            <tbody>
              <tr>
                <td class="text-muted label-cell">Type:</td>
                <td class="text-dark value-cell text-capitalize">{{ selectedType }} ({{ getFileType(detailsItem) }})</td>
              </tr>
              <tr>
                <td class="text-muted label-cell">Size:</td>
                <td class="text-dark value-cell">{{ selectedType === 'folder' ? '—' : formatSize(detailsItem?.size) }}</td>
              </tr>
              <tr>
                <td class="text-muted label-cell">Owner:</td>
                <td class="text-dark value-cell">
                  <span class="fw-semibold">{{ detailsItem?.owner?.name || 'Unknown Owner' }}</span>
                  <br><small class="text-muted">{{ detailsItem?.owner?.email || '' }}</small>
                </td>
              </tr>
              <tr>
                <td class="text-muted label-cell">Your Access:</td>
                <td class="value-cell">
                  <span class="badge-access" :class="getRoleBadgeClass(detailsItem?.role)">
                    {{ detailsItem?.role || 'No Access' }}
                  </span>
                </td>
              </tr>
              <tr>
                <td class="text-muted label-cell">Shared Date:</td>
                <td class="text-dark value-cell">{{ formatFullDate(detailsItem?.created_at || detailsItem?.updated_at) }}</td>
              </tr>
              <tr>
                <td class="text-muted label-cell">Last Modified:</td>
                <td class="text-dark value-cell">{{ formatFullDate(detailsItem?.updated_at) }}</td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4 border-top pt-2">
          <button class="btn btn-secondary btn-sm px-4" style="border-radius: 6px; font-size: 14px;" @click="showDetailsModal = false">Close</button>
          <button class="btn btn-primary btn-sm px-4 d-flex align-items-center gap-1" style="border-radius: 6px; font-size: 14px;" @click="handleDetailsDownload(detailsItem)">
            <i class="ti ti-download"></i> Download
          </button>
        </div>
      </div>
    </div>

    <!-- 👁️ File Preview Modal -->
    <div v-if="showPreviewModal" class="preview-backdrop" @click.self="showPreviewModal = false">
      <div class="preview-header">
        <div class="d-flex align-items-center gap-2 text-white">
          <i :class="getFileIcon(previewFile)" class="fs-4"></i>
          <span class="preview-filename">{{ previewFile?.original_name || previewFile?.name }}</span>
        </div>
        <button class="btn-preview-close" @click="showPreviewModal = false">
          <i class="ti ti-x"></i>
        </button>
      </div>

      <div class="preview-body">
        <div class="preview-content-card shadow-lg animated scaleIn">
          <iframe v-if="getFileType(previewFile) === 'pdf'" :src="getFileUrl(previewFile)" class="preview-frame"></iframe>
          <div v-if="getFileType(previewFile) === 'image'" class="preview-image-wrapper"><img :src="getFileUrl(previewFile)" class="preview-image" /></div>
          
          <div v-if="getFileType(previewFile) === 'excel' || getFileType(previewFile) === 'csv'" class="excel-preview-wrapper">
            <table class="excel-table">
              <thead>
                <tr>
                  <th class="excel-row-num"></th>
                  <th v-for="(h, index) in excelHeaders" :key="'h-' + index">{{ h }}</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(row, rIndex) in excelData" :key="'r-' + rIndex">
                  <td class="excel-row-num">{{ rIndex + 1 }}</td>
                  <td v-for="(cell, cIndex) in row" :key="'c-' + cIndex">{{ cell || '' }}</td>
                </tr>
              </tbody>
            </table>
          </div>

          <iframe v-if="getFileType(previewFile) === 'word'" :src="'https://view.officeapps.live.com/op/embed.aspx?src=' + encodeURIComponent(getFileUrl(previewFile))" class="preview-frame"></iframe>

          <div v-if="getFileType(previewFile) === 'other'" class="preview-unsupported">
            <i class="ti ti-file-unknown fs-1 mb-3 text-muted"></i>
            <p class="mb-0">No preview available for this file type.</p>
            <button class="btn btn-drive-primary mt-3" @click="downloadFile(previewFile)">
              <i class="ti ti-download me-1"></i> Download File
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- 🚫🔒 NEW: প্রফেশনাল পারমিশন ডিনাইড অ্যালার্ট মডাল (Google Drive Style) -->
    <div v-if="showPermissionModal" class="modal-backdrop-custom" @click.self="showPermissionModal = false">
      <div class="modal-box border-top-danger shadow-lg animated scaleIn" style="width: 440px;" @click.stop>
        <div class="d-flex align-items-start gap-3">
          <div class="permission-lock-icon-wrapper">
            <i class="ti ti-lock-square-rounded text-danger fs-3"></i>
          </div>
          <div class="flex-grow-1">
            <h5 class="modal-drive-title mb-2 text-danger-custom">Permission Required</h5>
            <p class="text-muted mb-0" style="font-size: 14px; line-height: 1.5;">
              {{ permissionModalMessage }}
            </p>
          </div>
        </div>
        <div class="d-flex justify-content-end gap-2 mt-4">
          <button class="btn btn-permission-dismiss" @click="showPermissionModal = false">Got it</button>
        </div>
      </div>
    </div>

  </div>
</template>

<script setup>
import { ref, computed, onMounted, nextTick } from 'vue';
import axios from 'axios';
import * as XLSX from "xlsx";

// ডাটা সোর্স স্টেট
const sharedFolders = ref([]);
const sharedFiles = ref([]);
const searchQuery = ref('');
const loading = ref(true);

// মডাল ও কন্ট্রোল স্টেট
const excelData = ref([]);
const excelHeaders = ref([]);
const showPreviewModal = ref(false);
const previewFile = ref(null);
const showRenameModal = ref(false);
const showTrashModal = ref(false);
const showDetailsModal = ref(false);

// পারমিশন অ্যালার্ট মডাল স্টেট
const showPermissionModal = ref(false);
const permissionModalMessage = ref('');

const currentFolderId = ref(null);
const folderStack = ref([]);
const isOpeningFolder = ref(false);

const renameName = ref('');
const selectedItem = ref(null);
const detailsItem = ref(null);
const selectedType = ref('');
const activeDropdown = ref(null);
const renameInput = ref(null);

const selectedItemName = computed(() => {
  if (showDetailsModal.value && detailsItem.value) {
    return detailsItem.value.original_name || detailsItem.value.name || '';
  }
  if (!selectedItem.value) return '';
  return selectedItem.value.original_name || selectedItem.value.name || '';
});

onMounted(() => {
  fetchSharedData();
});

// 🔄 ডাটা ফেচিং মেথড
const fetchSharedData = async () => {
  try {
    loading.value = true;
    const response = await axios.get('/backend/create', {
      params: { parent_id: currentFolderId.value }
    });
    sharedFolders.value = response.data.shared_folders || [];
    sharedFiles.value = response.data.shared_files || [];
  } catch (error) {
    console.error('Error fetching shared folders:', error);
  } finally {
    loading.value = false;
  }
};

// 📁 ফোল্ডারে প্রবেশ করার লজিক
const enterFolder = async (folder) => {
  if (isOpeningFolder.value) return;
  isOpeningFolder.value = true;
  closeAllDropdowns();

  const alreadyLast = folderStack.value[folderStack.value.length - 1];
  if (alreadyLast && alreadyLast.id === folder.id) {
    isOpeningFolder.value = false;
    return;
  }

  folderStack.value.push(folder);
  currentFolderId.value = folder.id;
  searchQuery.value = '';

  await fetchSharedData();
  setTimeout(() => { isOpeningFolder.value = false; }, 300);
};

const goBack = () => {
  closeAllDropdowns();
  folderStack.value.pop();
  const previousFolder = folderStack.value[folderStack.value.length - 1];
  currentFolderId.value = previousFolder ? previousFolder.id : null;
  searchQuery.value = '';
  fetchSharedData();
};

const goRoot = () => {
  closeAllDropdowns();
  currentFolderId.value = null;
  folderStack.value = [];
  searchQuery.value = '';
  fetchSharedData();
};

// 👁️ ফাইল প্রিভিউ মেকানিজম
const openPreview = async (file) => {
  previewFile.value = file;
  showPreviewModal.value = true;
  const type = getFileType(file);
  if (type === 'excel' || type === 'csv') { await loadExcel(file); }
};

const loadExcel = async (file) => {
  const res = await fetch(`/backend/files/download/${file.id}`);
  const buffer = await res.arrayBuffer();
  const workbook = XLSX.read(buffer, { type: "array" });
  const sheetName = workbook.SheetNames[0];
  const sheet = workbook.Sheets[sheetName];
  const json = XLSX.utils.sheet_to_json(sheet, { header: 1 });
  excelHeaders.value = json[0] || [];
  excelData.value = json.slice(1);
};

const getFileType = (file) => {
  if (!file) return 'unknown';
  const name = (file.original_name || file.name || '').toLowerCase();
  const mime = (file.mime_type || '').toLowerCase();
  if (mime.includes('pdf') || name.endsWith('.pdf')) return 'pdf';
  if (mime.includes('image')) return 'image';
  if (name.endsWith('.xlsx') || name.endsWith('.xls')) return 'excel';
  if (name.endsWith('.csv')) return 'csv';
  if (name.endsWith('.doc') || name.endsWith('.docx')) return 'word';
  return 'other';
};

const getFileUrl = (file) => { return `/backend/files/download/${file.id}`; };

// 🔒 রেনেম করার আগে ফ্রন্টএন্ড পারমিশন ভ্যালিডেশন চেক
const checkAndOpenRenameModal = (item, type) => {
  closeAllDropdowns();
  if (item.role !== 'editor') {
    permissionModalMessage.value = `You only have 'Viewer' access to this ${type}. You do not have permission to rename or edit this item. Please contact the owner if you need write access.`;
    showPermissionModal.value = true;
    return;
  }
  openRenameModal(item, type);
};

// 📝 রেনেম মডাল ওপেন ও সাবমিট
const openRenameModal = (item, type) => {
  selectedItem.value = item;
  selectedType.value = type;
  renameName.value = item.original_name || item.name;
  showRenameModal.value = true;
  nextTick(() => {
    renameInput.value?.focus();
    renameInput.value?.select();
  });
};

const submitRename = async () => {
  if (!selectedItem.value || !renameName.value.trim()) return;
  try {
    const url = selectedType.value === 'folder' 
      ? `/backend/folders/${selectedItem.value.id}/rename` 
      : `/backend/files/${selectedItem.value.id}/rename`;
      
    await axios.post(url, { name: renameName.value });
    selectedItem.value.name = renameName.value;
    if (selectedType.value === 'file') selectedItem.value.original_name = renameName.value;
    showRenameModal.value = false;
  } catch (error) {
    showRenameModal.value = false;
    // ব্যাকএন্ড যদি ৪MD বা কোন ৪0৩ এরর রেসপন্স থ্রো করে, মডাল অ্যালার্ট পপ-আপ হবে
    permissionModalMessage.value = error.response?.data?.message || 'Action denied. You do not have sufficient permissions to modify this item.';
    showPermissionModal.value = true;
  }
};

// 🗑️ ডিলিট লজিক
const triggerTrashModal = (item, type) => {
  closeAllDropdowns();
  selectedItem.value = item;
  selectedType.value = type;
  showTrashModal.value = true;
};

const submitMoveToTrash = async () => {
  if (!selectedItem.value) return;
  try {
    const url = selectedType.value === 'folder' 
      ? `/backend/shared-folders/${selectedItem.value.id}/remove-link` 
      : `/backend/shared-files/${selectedItem.value.id}/remove-link`;
      
    await axios.post(url);
    if (selectedType.value === 'folder') {
      sharedFolders.value = sharedFolders.value.filter(f => f.id !== selectedItem.value.id);
    } else {
      sharedFiles.value = sharedFiles.value.filter(f => f.id !== selectedItem.value.id);
    }
    showTrashModal.value = false;
  } catch (error) {
    if (error.response && (error.response.status === 403 || error.response.status === 401)) {
      showTrashModal.value = false;
      permissionModalMessage.value = error.response?.data?.message || 'You do not have permission to remove this shortcut from shared logs.';
      showPermissionModal.value = true;
    } else {
      if (selectedType.value === 'folder') {
        sharedFolders.value = sharedFolders.value.filter(f => f.id !== selectedItem.value.id);
      } else {
        sharedFiles.value = sharedFiles.value.filter(f => f.id !== selectedItem.value.id);
      }
      showTrashModal.value = false;
    }
  }
};

// ℹ️ ডিটেইলস মডাল ওপেন মেথড
const openDetailsModal = (item, type) => {
  closeAllDropdowns();
  detailsItem.value = item;
  selectedType.value = type;
  showDetailsModal.value = true;
};

const handleDetailsDownload = (item) => {
  showDetailsModal.value = false;
  if (selectedType.value === 'folder') {
    downloadFolder(item);
  } else {
    downloadFile(item);
  }
};

// 📥 ডাউনলোড একশন
const downloadFolder = (folder) => {
  closeAllDropdowns();
  window.location.href = `/backend/folders/${folder.id}/download`; 
};

const downloadFile = (file) => {
  closeAllDropdowns();
  window.location.href = `/backend/files/download/${file.id}`;
};

// 🔘 ড্রপডাউন ও ইউটিলিটি মেথডস
const toggleDropdown = (prefix, id) => {
  const targetKey = prefix + id;
  activeDropdown.value = activeDropdown.value === targetKey ? null : targetKey;
};

const closeAllDropdowns = () => { activeDropdown.value = null; };

const getRoleBadgeClass = (role) => {
  if (role === 'editor') return 'badge-editor';
  return 'badge-viewer';
};

const formatDate = (date) => {
  if (!date) return '—';
  const d = new Date(date);
  const today = new Date();
  if (d.toDateString() === today.toDateString()) {
    return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
  }
  return d.toLocaleDateString([], { month: 'short', day: 'numeric', year: 'numeric' });
};

const formatFullDate = (date) => {
  if (!date) return '—';
  const d = new Date(date);
  return d.toLocaleDateString([], { month: 'long', day: 'numeric', year: 'numeric' }) + ' at ' + d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
};

const formatSize = (size) => {
  if (!size) return '—';
  const kb = size / 1024;
  const mb = kb / 1024;
  if (mb >= 1) return mb.toFixed(1) + ' MB';
  return kb.toFixed(1) + ' KB';
};

const getFileIcon = (file) => {
  if (!file) return 'ti ti-file text-primary';
  const type = file.mime_type || '';
  if (type.includes('image')) return 'ti ti-photo text-success';
  if (type.includes('pdf')) return 'ti ti-file-type-pdf text-danger';
  if (type.includes('video')) return 'ti ti-movie text-danger';
  if (type.includes('audio')) return 'ti ti-headphones text-danger';
  if (type.includes('spreadsheet') || type.includes('excel')) return 'ti ti-table text-success';
  if (type.includes('word')) return 'ti ti-file-text text-primary';
  return 'ti ti-file text-primary';
};

// 🔍 লাইভ ফিল্টারিং কুয়েরি
const filteredSharedFolders = computed(() => {
  return sharedFolders.value.filter(folder =>
    folder.name.toLowerCase().includes(searchQuery.value.toLowerCase())
  );
});

const filteredSharedFiles = computed(() => {
  return sharedFiles.value.filter(file =>
    (file.original_name || file.name || '').toLowerCase().includes(searchQuery.value.toLowerCase())
  );
});
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap');

.drive-container {
  font-size: 21px;
  cursor: pointer;
  font-weight: 500;
  background: #ffffff;
  border-radius: 16px;
  padding-bottom: 220px;
  overflow: visible;
  font-family: 'Roboto', Roboto, Arial, sans-serif;
  color: #1f1f1f;
  -webkit-font-smoothing: antialiased;
}
.search-wrapper { position: relative; }
.breadcrumbHover { padding: 3px 17px; }
.breadcrumbHover:hover { border-radius: 28px; background: #efeded; }
.search-input {
  background: #edf2fa9e;
  border: 1px solid transparent;
  border-radius: 24px;
  padding-left: 56px;
  height: 44px;
  font-size: 16px; 
  font-weight: 400;
  color: #1f1f1f;
  transition: background-color 0.15s, box-shadow 0.15s;
}
.search-input:focus {
  background: #ffffff;
  box-shadow: 0 1px 2px 0 rgba(60,64,67,0.3), 0 1px 3px 1px rgba(60,64,67,0.15);
  border-color: transparent;
  outline: none;
}
.search-icon { position: absolute; left: 20px; top: 50%; transform: translateY(-50%); font-size: 22px; color: #444746; }
.btn-back-folder {
  background: #ffffff;
  color: #1f1f1f;
  border: 1px solid #747775;
  border-radius: 24px;
  padding: 8px 20px; 
  font-size: 15px; 
  font-weight: 500;
  letter-spacing: .25px;
  box-shadow: 0 1px 2px 0 rgba(60,64,67,0.3), 0 1px 3px 1px rgba(60,64,67,0.15);
}
.btn-back-folder:hover { background: #f1f3f4; box-shadow: 0 1px 3px 0 rgba(60,64,67,0.3), 0 4px 8px 3px rgba(60,64,67,0.15); }
.breadcrumb-link { font-size: 21px; cursor: pointer; font-weight: 500; }
.drive-table-wrapper { width: 100%; min-height: 520px; overflow: visible; padding-bottom: 180px; }
.drive-table { width: 100%; border-collapse: collapse; background: #ffffff; }
.drive-table thead tr { border-bottom: 1px solid #c4c7c5; }
.drive-table th { font-size: 15px; font-weight: 500; color: #444746; padding: 16px 20px; text-align: left; }
.drive-table tbody tr { border-bottom: 1px solid #e3e3e3; height: 68px; }
.drive-table tbody tr:hover { background: #f1f3f4; }
.drive-table td { padding: 12px 20px; font-size: 15px; font-weight: 400; color: #1f1f1f; vertical-align: middle; }
.name-cell { display: flex; align-items: center; gap: 16px; font-size: 16px; font-weight: 400; color: #1f1f1f; cursor: pointer; }
.folder-icon-table { font-size: 26px; color: #5f6368; flex-shrink: 0; }
.file-icon-table { font-size: 24px; flex-shrink: 0; }
.btn-dots { width: 40px; height: 40px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; }
.dropdown-menu { position: absolute; top: 100%; right: 0; z-index: 99999; border: none; border-radius: 8px; min-width: 250px; background: #ffffff; box-shadow: 0 2px 12px rgba(0,0,0,.2); padding: 8px 0; }
.dropdown-item { padding: 8px 20px; font-size: 15px; font-weight: 400; color: #1f1f1f; }

/* Dynamic Access Badges */
.badge-access { font-size: 11px; padding: 2px 8px; border-radius: 12px; font-weight: 500; text-transform: capitalize; display: inline-flex; align-items: center; }
.badge-editor { background: #e8f0fe; color: #1a73e8; border: 1px solid #c3dbfa; }
.badge-viewer { background: #f1f3f4; color: #5f6368; border: 1px solid #e3e3e3; }

/* Custom Modals Base CSS */
.modal-backdrop-custom { position: fixed; inset: 0; background: rgba(32,33,36,.4); display: flex; align-items: center; justify-content: center; z-index: 2000; }
.modal-box { background: #ffffff; width: 450px; padding: 24px; border-radius: 12px; box-shadow: 0 10px 35px rgba(0,0,0,.2); }
.modal-drive-title { font-size: 20px; font-weight: 500; color: #202124; }
.drive-modal-input { border: 1px solid #dadce0; border-radius: 8px; padding: 12px 16px; font-size: 16px; color: #202124; width: 100%; }
.drive-modal-input:focus { border-color: #1a73e8; box-shadow: 0 0 0 1px #1a73e8; outline: none; }
.btn-drive-text { color: #1a73e8; font-size: 15px; font-weight: 500; padding: 10px 24px; border: none; background: transparent; }
.btn-drive-primary { background: #1a73e8; color: #ffffff; border-radius: 6px; padding: 10px 26px; font-size: 15px; font-weight: 500; border: none; }
.btn-drive-primary:hover { background: #1557b0; }
.btn-drive-danger { background: #d93025; color: #ffffff; border-radius: 6px; padding: 10px 26px; font-size: 15px; font-weight: 500; border: none; }
.btn-drive-danger:hover { background: #b2241a; }
.trash-icon-circle-wrapper { background: #fce8e6; width: 46px; height: 46px; border-radius: 50%; display: flex; align-items: center; justify-content: center; }

/* View Details Modal Styling */
.details-info-table th, .details-info-table td { padding: 8px 4px; font-size: 14px; vertical-align: top; }
.details-info-table .label-cell { width: 30%; font-weight: 500; }
.details-info-table .value-cell { width: 70%; line-height: 1.4; }

/* 🔒 Permission Alert Modal UI Styles */
.border-top-danger { border-top: 5px solid #d93025; }
.permission-lock-icon-wrapper { background: #fce8e6; width: 46px; height: 46px; border-radius: 10px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.text-danger-custom { color: #c5221f; font-weight: 600; }
.btn-permission-dismiss { background: #f1f3f4; color: #1a73e8; border-radius: 6px; padding: 8px 24px; font-size: 14px; font-weight: 500; border: 1px solid #dadce0; transition: background 0.2s; }
.btn-permission-dismiss:hover { background: #e8eaed; color: #1557b0; }

.animated { animation-duration: .18s; animation-fill-mode: both; }
@keyframes scaleIn { from { opacity: 0; transform: scale(.96); } to { opacity: 1; transform: scale(1); } }
.scaleIn { animation-name: scaleIn; }

/* Preview Framework CSS */
.preview-backdrop { position: fixed; inset: 0; background: rgba(30, 30, 30, 0.92); display: flex; flex-direction: column; z-index: 3000; }
.preview-header { height: 60px; background: rgba(0, 0, 0, 0.4); display: flex; align-items: center; justify-content: space-between; padding: 0 24px; border-bottom: 1px solid rgba(255, 255, 255, 0.1); }
.preview-filename { font-size: 16px; font-weight: 400; color: #ffffff; }
.btn-preview-close { background: transparent; border: none; color: #e3e3e3; font-size: 22px; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; }
.btn-preview-close:hover { background: rgba(255, 255, 255, 0.1); color: #ffffff; }
.preview-body { flex-grow: 1; padding: 24px; display: flex; align-items: center; justify-content: center; overflow: hidden; }
.preview-content-card { background: #ffffff; width: 90%; height: 100%; border-radius: 12px; overflow: hidden; display: flex; flex-direction: column; }
.preview-frame { width: 100%; height: 100%; border: none; }
.preview-image-wrapper { width: 100%; height: 100%; background: #1e1e1e; display: flex; align-items: center; justify-content: center; }
.preview-image { max-width: 100%; max-height: 100%; object-fit: contain; }
.excel-preview-wrapper { width: 100%; height: 100%; overflow: auto; background: #f8f9fa; }
.excel-table { width: 100%; border-collapse: separate; border-spacing: 0; font-family: Arial, sans-serif; font-size: 13px; }
.excel-table th { background: #f1f3f4; color: #5f6368; font-weight: normal; text-align: center; padding: 8px 12px; border-right: 1px solid #c4c7c5; border-bottom: 2px solid #dadce0; position: sticky; top: 0; z-index: 10; user-select: none; }
.excel-table td { padding: 6px 12px; border-right: 1px solid #e0e0e0; border-bottom: 1px solid #e0e0e0; color: #202124; background: #ffffff; white-space: nowrap; }
.excel-row-num { background: #f1f3f4 !important; color: #70757a; text-align: center; font-size: 11px; width: 40px; position: sticky; left: 0; z-index: 5; border-right: 2px solid #dadce0 !important; }
.excel-table tbody tr:hover td { background: #e8f0fe; }
.preview-unsupported { display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%; color: #5f6368; font-size: 15px; }
</style>