<template>
  <div class="container-fluid drive-container p-4" @click="closeAllDropdowns">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 pb-3 border-bottom-clean">
      
      <div class="d-flex align-items-center gap-3 header-left-block">
        <button v-if="currentFolderId" class="btn btn-back-folder" @click.stop="goBack">
          <i class="ti ti-arrow-left"></i>
        </button>
        <div class="welcome_drive">
          <h3 class="m-0">Trash</h3>
        </div>
      </div>

      <div class="flex-grow-1 mx-md-4 search-middle-block" @click.stop>
        <div class="position-relative search-input-wrapper">
          <i class="ti ti-search search-icon-inside position-absolute top-50 translate-middle-y text-muted"></i>
          <input 
            type="text" 
            v-model="searchQuery" 
            class="form-control search-drive-input" 
            placeholder="Search in Trash"
          />
          <button v-if="searchQuery" class="btn btn-clear-search position-absolute top-50 end-0 translate-middle-y me-2" @click="searchQuery = ''">
            <i class="ti ti-x"></i>
          </button>
        </div>
      </div>

      <div class="d-flex align-items-center gap-2 justify-content-end filter-right-block">
        
        <div class="dropdown position-relative" @click.stop>
          <button 
            class="btn btn-outline-filter dropdown-toggle" 
            :class="{ 'filter-active': selectedType }"
            type="button" 
            @click="toggleFilterDropdown('type')"
          >
            {{ selectedType ? selectedType : 'Type' }} <i class="ti ti-chevron-down ms-1 fs-6"></i>
          </button>
          <ul class="dropdown-menu shadow-sm filter-scrollable-menu" v-if="activeFilterDropdown === 'type'">
            <li v-if="selectedType">
              <a class="dropdown-item text-danger fw-medium" href="#" @click.prevent="selectTypeFilter('')">
                <i class="ti ti-x me-2"></i> Clear Filter
              </a>
            </li>
            <li v-for="type in typeOptions" :key="type.label">
              <a class="dropdown-item d-flex align-items-center gap-2" href="#" @click.prevent="selectTypeFilter(type.label)">
                <i :class="type.icon"></i> {{ type.label }}
              </a>
            </li>
          </ul>
        </div>

        <div class="dropdown position-relative" @click.stop>
          <button 
            class="btn btn-outline-filter dropdown-toggle" 
            :class="{ 'filter-active': selectedModified }"
            type="button" 
            @click="toggleFilterDropdown('modified')"
          >
            {{ selectedModified ? selectedModified : 'Modified' }} <i class="ti ti-chevron-down ms-1 fs-6"></i>
          </button>
          <div class="dropdown-menu shadow-sm p-0 modified-custom-menu" v-if="activeFilterDropdown === 'modified'">
            <ul class="list-unstyled m-0 py-2">
              <li v-for="time in modifiedOptions" :key="time">
                <a class="dropdown-item d-flex justify-content-between align-items-center" href="#" @click.prevent="selectModifiedFilter(time)">
                  {{ time }}
                  <i v-if="selectedModified === time" class="ti ti-check text-primary"></i>
                </a>
              </li>
            </ul>
            <div class="border-top-clean px-3 py-2 d-flex justify-content-between align-items-center bg-light-footer">
              <button class="btn btn-link btn-sm text-decoration-none text-muted p-0" @click="clearModifiedFilter">Clear all</button>
              <button class="btn btn-link btn-sm text-decoration-none text-muted p-0" @click="activeFilterDropdown = null">Cancel</button>
              <button class="btn btn-link btn-sm text-decoration-none text-primary fw-medium p-0" @click="activeFilterDropdown = null">Apply</button>
            </div>
          </div>
        </div>

        <div class="dropdown position-relative" @click.stop>
          <button 
            class="btn btn-outline-filter dropdown-toggle" 
            :class="{ 'filter-active': selectedSource }"
            type="button" 
            @click="toggleFilterDropdown('source')"
          >
            {{ selectedSource ? selectedSource : 'Source' }} <i class="ti ti-chevron-down ms-1 fs-6"></i>
          </button>
          <ul class="dropdown-menu shadow-sm" v-if="activeFilterDropdown === 'source'">
            <li v-for="source in sourceOptions" :key="source.label">
              <a class="dropdown-item d-flex align-items-center gap-2" href="#" @click.prevent="selectSourceFilter(source.label)">
                <img :src="source.img" width="18" height="18" alt="source-icon" /> {{ source.label }}
              </a>
            </li>
          </ul>
        </div>

      </div>
    </div>

    <div v-if="currentFolderId" class="breadcrumb-drive mb-4 d-flex align-items-center flex-wrap">
      <span class="breadcrumb-link breadcrumbHover" @click.stop="goRoot">Trash Root</span>
      <span v-for="folder in folderStack" :key="folder.id" class="d-flex align-items-center">
        <span class="mx-2 text-muted-custom"><i class="ti ti-chevron-right"></i></span>
        <span class="breadcrumb-link breadcrumbHover">{{ folder.name }}</span>
      </span>
    </div>

    <div v-if="!currentFolderId && filteredTrashItems.length" class="alert alert-trash-info d-flex justify-content-between align-items-center px-4 py-3 mb-4" role="alert">
      <span class="text-dark-custom">Items in trash will be deleted forever after 30 days</span>
      <button class="btn btn-link btn-empty-trash p-0" @click.stop="openEmptyTrashModal">Empty trash</button>
    </div>

    <div v-if="filteredTrashItems.length" class="drive-table-wrapper">
      <table class="drive-table">
        <thead>
          <tr>
            <th style="width: 40%;" class="sortable-header">
              Name <i class="ti ti-arrow-narrow-down ms-1 text-primary"></i>
            </th>
            <th style="width: 15%;">Owner</th>
            <th style="width: 15%;">Date trashed</th>
            <th style="width: 12%;">File size</th>
            <th style="width: 15%;">Original location</th>
            <th style="width: 3%;" class="text-end">
              <i class="ti ti-baseline-density fs-5 text-muted-custom"></i>
            </th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="item in filteredTrashItems" :key="item.type + '-' + item.id" @click="handleItemClick(item)">
            <td class="name-cell">
              <i style="color: #ffc020;" v-if="item.type === 'folder'" class="ti ti-folder-filled folder-card-icon me-2"></i>
              <i v-else :class="getFileIcon(item)" class="file-icon-table me-2"></i>
              <span class="text-truncate text-dark-title" style="max-width: 350px;">
                {{ item.original_name || item.name }}
              </span>
            </td>
            
            <td class="text-secondary-label">
              <div class="d-flex align-items-center gap-2">
                <div class="avatar-circle">me</div>
                <span>{{ item.owner?.name || 'me' }}</span>
              </div>
            </td>
            
            <td class="text-secondary-label">{{ formatDate(item.deleted_at || item.updated_at) }}</td>
            
            <td class="text-secondary-label">{{ item.type === 'file' ? formatSize(item.size) : '—' }}</td>
            
            <td class="text-secondary-label">
              <span class="location-badge">
                <i class="ti ti-brand-google-drive me-1"></i> {{ item.folder?.name || 'My Drive' }}
              </span>
            </td>
            
            <td class="text-end position-relative">
              <button class="btn btn-sm btn-dots" @click.prevent.stop="toggleDropdown(item.type + '-', item.id)">
                <i class="ti ti-dots-vertical"></i>
              </button>
              
              <ul class="dropdown-menu dropdown-menu-left-open shadow-sm d-block text-start animate-fade-in" v-if="activeDropdown === item.type + '-' + item.id">
                <li>
                  <a class="dropdown-item" href="#" @click.prevent.stop="openRestoreModal(item)">
                    <i class="ti ti-restore me-2 text-secondary"></i> Restore
                  </a>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li>
                  <a class="dropdown-item text-danger" href="#" @click.prevent.stop="openDeleteModal(item)">
                    <i class="ti ti-trash-x me-2"></i> Delete forever
                  </a>
                </li>
              </ul>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <div v-if="!filteredTrashItems.length" class="text-center" style="padding: 70px 20px 80px 20px; pointer-events: none;">
      <div style="margin-bottom: 30px; opacity: 0.8;">
        <img src="/no-files-.png" alt="No items" style="max-width: 400px; width: 100%; height: auto; display: block; margin: 0 auto;">
      </div>
      <div style="font-size: 18px; color: #6c757d; font-weight: 500; letter-spacing: 0.5px; line-height: 1.5;">
        No matching items found in trash
      </div>
    </div>

    <div v-if="showPreviewModal" class="preview-backdrop" @click.self="showPreviewModal = false">
      <div class="preview-header">
        <div class="d-flex align-items-center gap-2 text-white">
          <i :class="getFileIcon(previewFile)" class="fs-4"></i>
          <span class="preview-filename">{{ previewFile?.original_name || previewFile?.name }}</span>
        </div>
        <div class="d-flex align-items-center gap-3">
          <a :href="getFileUrl(previewFile)" download class="btn btn-sm btn-light d-flex align-items-center gap-1">
            <i class="ti ti-download"></i> Download
          </a>
          <button class="btn-preview-close" @click="showPreviewModal = false">
            <i class="ti ti-x"></i>
          </button>
        </div>
      </div>
      <div class="preview-body">
        <div class="preview-content-card shadow-lg">
          <object 
            v-if="getFileType(previewFile) === 'pdf'" 
            :data="getFileUrl(previewFile)" 
            type="application/pdf" 
            class="preview-frame"
          >
            <iframe :src="getFileUrl(previewFile)" class="preview-frame"></iframe>
          </object>
          
          <div v-if="getFileType(previewFile) === 'image'" class="preview-image-wrapper">
            <img :src="getFileUrl(previewFile)" class="preview-image" />
          </div>
          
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
          
          <div v-if="getFileType(previewFile) === 'word'" class="preview-unsupported">
            <i class="ti ti-file-text fs-1 mb-3 text-primary"></i>
            <h5 class="text-dark">Word Document Preview</h5>
            <p class="text-muted px-4 text-center">Local security policies may block embedding dynamic Word documents directly. Please download the CV to view it seamlessly.</p>
            <a :href="getFileUrl(previewFile)" download class="btn btn-primary mt-2">
              <i class="ti ti-download me-1"></i> Download CV / Document
            </a>
          </div>
          
          <div v-if="getFileType(previewFile) === 'other'" class="preview-unsupported">
            <i class="ti ti-file-unknown fs-1 mb-3 text-muted"></i>
            <p class="mb-0">No dynamic preview available for this file type.</p>
            <a :href="getFileUrl(previewFile)" download class="btn btn-outline-secondary btn-sm mt-3">Download File</a>
          </div>
        </div>
      </div>
    </div>

    <div v-if="showConfirmModal" class="modal-backdrop-custom" @click.self="showConfirmModal = false">
      <div class="modal-box shadow-lg animated scaleIn">
        
        <div class="d-flex align-items-start gap-3">
          <div 
            class="icon-circle-wrapper"
            :class="{
              'bg-danger-light text-danger': confirmModalData.type === 'delete' || confirmModalData.type === 'empty',
              'bg-primary-light text-primary': confirmModalData.type === 'restore'
            }"
          >
            <i :class="confirmModalData.type === 'delete' || confirmModalData.type === 'empty' ? 'ti ti-trash-x fs-4' : 'ti ti-restore fs-4'"></i>
          </div>
          
          <div class="flex-grow-1">
            <h5 class="modal-drive-title mb-2">{{ confirmModalData.title }}</h5>
            <p class="modal-drive-subtitle mb-0">
              {{ confirmModalData.message }}
            </p>
          </div>
        </div>
        
        <div class="d-flex justify-content-end gap-2 mt-4">
          <button type="button" class="btn btn-drive-text text-secondary-custom" @click="showConfirmModal = false">
            Cancel
          </button>
          <button 
            type="button" 
            :class="confirmModalData.type === 'delete' || confirmModalData.type === 'empty' ? 'btn-drive-danger' : 'btn-drive-primary'"
            @click="confirmModalAction"
          >
            {{ confirmModalData.confirmText }}
          </button>
        </div>

      </div>
    </div>

  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import axios from 'axios';
import * as XLSX from "xlsx";

import { useToast } from '../../composables/useToast';
const { showSuccess, showError, showLoading, hideLoading } = useToast();

const myFolders = ref([]);
const files = ref([]);
const activeDropdown = ref(null);
const activeFilterDropdown = ref(null);

const searchQuery = ref('');
const selectedType = ref('');
const selectedModified = ref('');
const selectedSource = ref('');

const currentFolderId = ref(null);
const folderStack = ref([]);
const isOpeningFolder = ref(false);

const showPreviewModal = ref(false);
const previewFile = ref(null);
const excelData = ref([]);
const excelHeaders = ref([]);

// Dynamic Modal States
const showConfirmModal = ref(false);
const selectedItemToAction = ref(null);
const confirmModalData = ref({
  type: '', // 'restore', 'delete', 'empty'
  title: '',
  message: '',
  confirmText: ''
});

const typeOptions = [
  { label: 'Folders', icon: 'ti ti-folder text-secondary' },
  { label: 'Documents', icon: 'ti ti-file-text text-primary' },
  { label: 'Spreadsheets', icon: 'ti ti-table text-success' },
  { label: 'Presentations', icon: 'ti ti-presentation text-warning' },
  { label: 'Vids', icon: 'ti ti-video text-info' },
  { label: 'Gemini Gems', icon: 'ti ti-diamond text-primary' },
  { label: 'Gemini Conversations', icon: 'ti ti-sparkles text-info' },
  { label: 'Forms', icon: 'ti ti-forms text-purple' },
  { label: 'Photos & images', icon: 'ti ti-photo text-danger' },
  { label: 'PDFs', icon: 'ti ti-file-type-pdf text-danger' },
  { label: 'Videos', icon: 'ti ti-movie text-danger' },
  { label: 'Archives (zip)', icon: 'ti ti-zip text-secondary' },
  { label: 'Audio', icon: 'ti ti-headphones text-danger' },
  { label: 'Drawings', icon: 'ti ti-brush text-warning' },
  { label: 'Sites', icon: 'ti ti-browser text-primary' }
];

const modifiedOptions = [
  'Today', 'Last 7 days', 'Last 30 days', 'This year (2026)', 'Last year (2025)', 'Custom date range'
];

const sourceOptions = [
  { label: 'Gmail', img: 'https://cdn-icons-png.flaticon.com/512/732/732200.png' },
  { label: 'Meet', img: 'https://cdn-icons-png.flaticon.com/512/9375/9375306.png' }
];

onMounted(() => {
  fetchTrashItems();
});

const fetchTrashItems = async () => {
  showLoading('Loading trash items...'); 
  try {
    const response = await axios.get('/backend/gettrash', { 
      params: { 
        is_trash: true,
        parent_id: currentFolderId.value 
      } 
    });
    myFolders.value = response.data.my_folders || [];
    files.value = response.data.files || [];
  } catch (error) {
    showError('Failed to load trash items. Please refresh.'); 
  } finally {
    hideLoading();
  }
};

const combinedTrashItems = computed(() => {
  const foldersWithItemType = myFolders.value.map(f => ({ ...f, type: 'folder' }));
  const filesWithItemType = files.value.map(f => ({ ...f, type: 'file' }));
  return [...foldersWithItemType, ...filesWithItemType];
});

const filteredTrashItems = computed(() => {
  return combinedTrashItems.value.filter(item => {
    const name = (item.original_name || item.name || '').toLowerCase();
    const matchesSearch = name.includes(searchQuery.value.toLowerCase());

    let matchesType = true;
    if (selectedType.value) {
      if (selectedType.value === 'Folders') {
        matchesType = item.type === 'folder';
      } else if (selectedType.value === 'PDFs') {
        matchesType = getFileType(item) === 'pdf';
      } else if (selectedType.value === 'Spreadsheets') {
        matchesType = getFileType(item) === 'excel' || getFileType(item) === 'csv';
      } else if (selectedType.value === 'Photos & images') {
        matchesType = getFileType(item) === 'image';
      } else if (selectedType.value === 'Documents') {
        matchesType = getFileType(item) === 'word';
      } else if (selectedType.value === 'Videos' || selectedType.value === 'Vids') {
        matchesType = (item.mime_type || '').toLowerCase().includes('video');
      }
    }

    let matchesModified = true;
    if (selectedModified.value) {
      const itemDate = new Date(item.deleted_at || item.updated_at);
      const today = new Date();
      today.setHours(0, 0, 0, 0);
      
      const diffTime = Math.abs(today - itemDate);
      const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));

      if (selectedModified.value === 'Today') {
        matchesModified = itemDate.toDateString() === new Date().toDateString();
      } else if (selectedModified.value === 'Last 7 days') {
        matchesModified = diffDays <= 7;
      } else if (selectedModified.value === 'Last 30 days') {
        matchesModified = diffDays <= 30;
      } else if (selectedModified.value === 'This year (2026)') {
        matchesModified = itemDate.getFullYear() === 2026;
      } else if (selectedModified.value === 'Last year (2025)') {
        matchesModified = itemDate.getFullYear() === 2025;
      }
    }

    return matchesSearch && matchesType && matchesModified;
  });
});

const toggleFilterDropdown = (filterName) => {
  activeFilterDropdown.value = activeFilterDropdown.value === filterName ? null : filterName;
  activeDropdown.value = null;
};

const selectTypeFilter = (label) => {
  selectedType.value = label;
  activeFilterDropdown.value = null;
};

const selectModifiedFilter = (time) => {
  selectedModified.value = selectedModified.value === time ? '' : time;
};

const clearModifiedFilter = () => {
  selectedModified.value = '';
  activeFilterDropdown.value = null;
};

const selectSourceFilter = (label) => {
  selectedSource.value = selectedSource.value === label ? '' : label;
  activeFilterDropdown.value = null;
};

const handleItemClick = (item) => {
  if (item.type === 'folder') {
    enterFolder(item);
  } else {
    openPreview(item);
  }
};

const enterFolder = async (folder) => {
  if (isOpeningFolder.value) return;
  isOpeningFolder.value = true;
  closeAllDropdowns();
  
  folderStack.value.push(folder);
  currentFolderId.value = folder.id;
  await fetchTrashItems();
  
  setTimeout(() => { isOpeningFolder.value = false; }, 300);
};

const goBack = () => {
  closeAllDropdowns();
  folderStack.value.pop();
  const previousFolder = folderStack.value[folderStack.value.length - 1];
  currentFolderId.value = previousFolder ? previousFolder.id : null;
  fetchTrashItems();
};

const goRoot = () => {
  closeAllDropdowns();
  currentFolderId.value = null;
  folderStack.value = [];
  fetchTrashItems();
};

const openPreview = async (file) => {
  previewFile.value = file;
  showPreviewModal.value = true;
  const type = getFileType(file);
  if (type === 'excel' || type === 'csv') {
    await loadExcel(file);
  }
};

const loadExcel = async (file) => {
  try {
    const res = await fetch(`/backend/files/download/${file.id}`);
    const buffer = await res.arrayBuffer();
    const workbook = XLSX.read(buffer, { type: "array" });
    const sheetName = workbook.SheetNames[0];
    const sheet = workbook.Sheets[sheetName];
    const json = XLSX.utils.sheet_to_json(sheet, { header: 1 });
    excelHeaders.value = json[0] || [];
    excelData.value = json.slice(1);
  } catch (err) {
    console.error("Error loading excel preview:", err);
  }
};

const getFileType = (file) => {
  if (!file) return 'other';
  const name = (file.original_name || file.name || '').toLowerCase();
  const mime = (file.mime_type || '').toLowerCase();
  if (mime.includes('pdf') || name.endsWith('.pdf')) return 'pdf';
  if (mime.includes('image')) return 'image';
  if (name.endsWith('.xlsx') || name.endsWith('.xls')) return 'excel';
  if (name.endsWith('.csv')) return 'csv';
  if (name.endsWith('.doc') || name.endsWith('.docx')) return 'word';
  return 'other';
};

const getFileUrl = (file) => file ? `/backend/files/download/${file.id}` : '#';

// Open Modal Triggers with Payload
const openRestoreModal = (item) => {
  closeAllDropdowns();
  selectedItemToAction.value = item;
  confirmModalData.value = {
    type: 'restore',
    title: 'Restore element?',
    message: `Are you sure you want to restore "${item.original_name || item.name}"? It will be moved back to its original location.`,
    confirmText: 'Restore'
  };
  showConfirmModal.value = true;
};

const openDeleteModal = (item) => {
  closeAllDropdowns();
  selectedItemToAction.value = item;
  confirmModalData.value = {
    type: 'delete',
    title: 'Delete forever?',
    message: `"${item.original_name || item.name}" will be deleted forever. You can't undo this action.`,
    confirmText: 'Delete forever'
  };
  showConfirmModal.value = true;
};

const openEmptyTrashModal = () => {
  closeAllDropdowns();
  selectedItemToAction.value = null; 
  confirmModalData.value = {
    type: 'empty',
    title: 'Empty trash?',
    message: 'All items in the trash will be permanently deleted. You won\'t be able to restore them.',
    confirmText: 'Empty trash'
  };
  showConfirmModal.value = true;
};

// Unified Confirmation Action Dispatcher
const confirmModalAction = async () => {
  const type = confirmModalData.value.type;
  showConfirmModal.value = false;

  if (type === 'restore') {
    await executeRestore();
  } else if (type === 'delete') {
    await executeDeleteForever();
  } else if (type === 'empty') {
    await executeEmptyTrash();
  }
};

const executeRestore = async () => {
  const item = selectedItemToAction.value;
  if (!item) return;

  showLoading(`Restoring ${item.type}...`);
  const url = item.type === 'folder' ? `/backend/folders/${item.id}/restore` : `/backend/files/${item.id}/restore`;

  try {
    const response = await axios.post(url);
    if (response.status === 200) {
      if (item.type === 'folder') {
        myFolders.value = myFolders.value.filter(f => f.id !== item.id);
      } else {
        files.value = files.value.filter(f => f.id !== item.id);
      }
      showSuccess('Item restored successfully!');
    }
  } catch (error) {
    showError(error.response?.data?.message || 'Failed to restore item.');
  } finally {
    hideLoading();
    selectedItemToAction.value = null;
  }
};

const executeDeleteForever = async () => {
  const item = selectedItemToAction.value;
  if (!item) return;

  showLoading(`Permanently deleting ${item.type}...`);
  const url = `/backend/files/${item.id}/force-delete`;

  try {
    const response = await axios.delete(url);
    if (response.status === 200) {
      if (item.type === 'folder') {
        myFolders.value = myFolders.value.filter(f => f.id !== item.id);
      } else {
        files.value = files.value.filter(f => f.id !== item.id);
      }
      showSuccess(response.data.message || 'Item deleted permanently!');
    }
  } catch (error) {
    showError(error.response?.data?.message || 'Failed to delete item permanently.');
  } finally {
    hideLoading();
    selectedItemToAction.value = null;
  }
};

const executeEmptyTrash = async () => {
  showLoading('Emptying trash...');
  try {
    const response = await axios.post('/backend/trash/empty');
    if (response.status === 200 || response.status === 204) {
      myFolders.value = [];
      files.value = [];
      showSuccess('Trash emptied successfully!');
    }
  } catch (error) {
    showError(error.response?.data?.message || 'Failed to empty trash.');
  } finally {
    hideLoading();
  }
};

const toggleDropdown = (prefix, id) => {
  const targetKey = prefix + id;
  activeDropdown.value = activeDropdown.value === targetKey ? null : targetKey;
  activeFilterDropdown.value = null;
};

const closeAllDropdowns = () => {
  activeDropdown.value = null;
  activeFilterDropdown.value = null;
};

const formatDate = (date) => {
  if (!date) return '—';
  const d = new Date(date);
  const today = new Date();
  if (d.toDateString() === today.toDateString()) {
    return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
  }
  return d.toLocaleDateString([], { month: 'short', day: 'numeric' });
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
  const type = (file.mime_type || '').toLowerCase();
  if (type.includes('image')) return 'ti ti-photo text-success';
  if (type.includes('pdf')) return 'ti ti-file-type-pdf text-danger';
  if (type.includes('spreadsheet') || type.includes('excel')) return 'ti ti-table text-success';
  if (type.includes('word')) return 'ti ti-file-text text-primary';
  return 'ti ti-file text-secondary';
};
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap');

.drive-container {
  font-size: 14px;
  background: #ffffff;
  border-radius: 16px;
  padding-bottom: 60px;
  font-family: 'Roboto', sans-serif;
  color: #1f1f1f;
}

.header-left-block { min-width: 120px; }
.search-middle-block { max-width: 680px; }
.search-input-wrapper { width: 100%; }

.search-drive-input {
  background-color: #f1f3f4;
  border: 1px solid transparent;
  border-radius: 24px;
  padding: 11px 16px 11px 54px;
  font-size: 15px;
  color: #1f1f1f;
  transition: background-color 0.2s, box-shadow 0.2s;
}
.search-drive-input:focus {
  background-color: #ffffff;
  box-shadow: 0 1px 1px 0 rgba(65,69,73,0.3), 0 1px 3px 1px rgba(65,69,73,0.15);
  outline: none;
}
.search-icon-inside { font-size: 19px; left: 20px; }
.btn-clear-search { background: transparent; border: none; color: #5f6368; padding: 4px 8px; }
.welcome_drive h3 { font-size: 22px; font-weight: 400; color: #1f1f1f; }
.border-bottom-clean { border-bottom: 1px solid #e3e3e3; }

.btn-back-folder {
  background: transparent; border: none; color: #444746; font-size: 18px; padding: 4px 8px; border-radius: 50%;
}
.btn-back-folder:hover { background-color: #f1f3f4; }

.btn-outline-filter {
  background: transparent; border: 1px solid #747775; color: #444746; border-radius: 8px; padding: 5px 14px; font-size: 14px; font-weight: 500;
}
.btn-outline-filter:hover { background: #f1f3f4; }
.filter-active { background-color: #c2e7ff !important; border-color: transparent !important; color: #001d35 !important; }

.dropdown-menu {
  display: block; position: absolute; top: 100%; left: 0; z-index: 1060; margin-top: 4px; min-width: 210px;
  background-color: #ffffff; border: none; border-radius: 8px;
  box-shadow: 0 1px 3px rgba(60,64,67,0.3), 0 4px 8px 3px rgba(60,64,67,0.15) !important;
}
.filter-scrollable-menu { max-height: 350px; overflow-y: auto; }
.modified-custom-menu { min-width: 240px; }
.bg-light-footer { background-color: #f8f9fa; border-radius: 0 0 8px 8px; }

.dropdown-item { padding: 8px 16px; font-size: 14px; color: #1f1f1f; cursor: pointer; }
.dropdown-item:hover { background-color: #f1f3f4; }

.drive-table-wrapper { background: #ffffff; }
.drive-table { width: 100%; border-collapse: collapse; }
.drive-table th { padding: 12px 16px; font-weight: 500; font-size: 14px; color: #444746; border-bottom: 1px solid #e3e3e3; }
.drive-table tbody tr { cursor: pointer; }
.drive-table tbody tr:hover { background-color: #f1f3f4; }
.drive-table td { padding: 10px 16px; font-size: 14px; color: #444746; border-bottom: 1px solid #f1f3f4; vertical-align: middle; }

.avatar-circle {
  width: 24px; height: 24px; background-color: #137333; color: white; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 11px;
}
.btn-dots { background: transparent; border: none; color: #444746; padding: 6px; border-radius: 50%; }
.btn-dots:hover { background-color: #e0e2e4; }

.animate-fade-in { animation: fadeIn 0.15s ease-out; }
@keyframes fadeIn {
  from { opacity: 0; transform: translateY(-4px); }
  to { opacity: 1; transform: translateY(0); }
}

.preview-backdrop {
  position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background-color: rgba(0, 0, 0, 0.88); z-index: 2000; display: flex; flex-direction: column;
}
.preview-header {
  height: 60px; background: rgba(24, 24, 24, 0.9); display: flex; align-items: center; justify-content: space-between; padding: 0 24px; border-bottom: 1px solid #333;
}
.btn-preview-close { background: transparent; border: none; color: #fff; font-size: 22px; cursor: pointer; opacity: 0.8; }
.btn-preview-close:hover { opacity: 1; }
.preview-body { flex: 1; display: flex; align-items: center; justify-content: center; padding: 20px; overflow: hidden; }
.preview-content-card { width: 100%; height: 100%; max-width: 950px; max-height: 85vh; background: #ffffff; border-radius: 8px; overflow: auto; display: flex; flex-direction: column; }
.preview-frame { width: 100%; height: 100%; border: none; flex: 1; min-height: 70vh; }
.preview-image-wrapper { width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; background: #1a1a1a; }
.preview-image { max-width: 100%; max-height: 100%; object-fit: contain; }
.excel-table { width: 100%; border-collapse: collapse; font-size: 13px; }
.excel-table th, .excel-table td { border: 1px solid #ddd; padding: 6px 8px; }

.preview-unsupported {
  display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 60px 20px; min-height: 400px; text-align: center; background: #f8f9fa; width: 100%; height: 100%;
}

.dropdown-menu-left-open {
    left: auto !important;
    right: 0 !important;
    top: 100% !important;
    margin-top: 4px !important;
    min-width: 270px !important;  
    padding: 4px 0 !important;
    background-color: #ffffff;
    border: none;
    border-radius: 8px !important;
    box-shadow: 0 1px 3px rgba(60,64,67,0.3), 0 4px 8px 3px rgba(60,64,67,0.15) !important;
}

.dropdown-menu-left-open .dropdown-item {
  padding: 6px 14px !important;  
  font-size: 13.5px !important;
  color: #1f1f1f;
  display: flex;
  align-items: center;
}

.dropdown-menu-left-open .dropdown-divider {
  margin: 4px 0 !important;
  border-top: 1px solid #e3e3e3;
}

/* ─── GOOGLE DRIVE MATERIAL 3 CONFIRMATION MODAL STYLES ─── */
.modal-backdrop-custom {
  position: fixed;
  top: 0;
  left: 0;
  width: 100vw;
  height: 100vh;
  background-color: rgba(0, 0, 0, 0.4);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 3050; /* Preview Backdrop-এর উপরে রাখার জন্য বাড়ানো হয়েছে */
}

.modal-box {
  background: #ffffff;
  border-radius: 10px;
  padding: 24px;
  width: 450px;
  max-width: 90%;
  box-sizing: border-box;
}

.icon-circle-wrapper {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}
.bg-danger-light { background-color: #fce8e6; }
.bg-primary-light { background-color: #e8f0fe; }

.modal-drive-title {
  color: #1f1f1f;
  font-weight: 500; 
  font-size: 18px;
  margin: 0;
}

.modal-drive-subtitle {
  color: #5f6368;
  font-size: 14px; 
  line-height: 1.5;
}

.btn-drive-text {
  background: transparent;
  border: none;
  padding: 10px 24px;
  font-weight: 500;
  font-size: 14px;
  border-radius: 100px;
  outline: none;
  cursor: pointer;
  transition: background-color 0.15s;
}
.btn-drive-text:hover {
  background-color: #f1f3f4;
}
.text-secondary-custom {
  color: #5f6368 !important;
}

.btn-drive-danger{
    background-color: #c5221f;
    color: #ffffff;
    border: none;
    padding: 5px 25px;
    font-weight: 500;
    font-size: 14px;
    border-radius: 9px;
    outline: none;
    cursor: pointer;
    transition: background-color 0.15s, box-shadow 0.15s;
}
.btn-drive-danger:hover {
  background-color: #b01b18;
  box-shadow: 0 1px 2px 0 rgba(60,64,67,0.3), 0 1px 3px 1px rgba(60,64,67,0.15);
}

.btn-drive-primary {
    background-color: #1a73e8;
    color: #ffffff;
    border: none;
    padding: 9px 33px;
    font-weight: 500;
    font-size: 14px;
    border-radius: 5px;
    outline: none;
    cursor: pointer;
    transition: background-color 0.15s, box-shadow 0.15s;
}
.btn-drive-primary:hover {
  background-color: #1557b0;
  box-shadow: 0 1px 2px 0 rgba(60,64,67,0.3), 0 1px 3px 1px rgba(60,64,67,0.15);
}

/* Animations */
.animated {
  animation-duration: 0.2s;
  animation-fill-mode: both;
  animation-timing-function: cubic-bezier(0, 0, 0.2, 1);
}
@keyframes scaleIn {
  from {
    opacity: 0;
    transform: scale(0.92);
  }
  to {
    opacity: 1;
    transform: scale(1);
  }
}
.scaleIn {
  animation-name: scaleIn;
}
</style>

```