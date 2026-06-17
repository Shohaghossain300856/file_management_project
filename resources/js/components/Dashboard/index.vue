<template>
  <div class="container-fluid drive-container p-4" @click="closeAllDropdowns">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 pb-3 border-bottom-clean">
      
      <div class="d-flex align-items-center gap-3 header-left-block">
        <button v-if="currentFolderId" class="btn btn-back-folder" @click.stop="goBack">
          <i class="ti ti-arrow-left"></i>
        </button>
        <div class="welcome_drive">
          <h3 class="m-0">{{ currentFolderId ? 'Welcome to Drive' : 'My Drive' }}</h3>
        </div>
      </div>

      <div class="flex-grow-1 mx-md-4 search-middle-block" @click.stop>
        <div class="position-relative search-input-wrapper">
          <i class="ti ti-search search-icon-inside position-absolute top-50 translate-middle-y text-muted"></i>
          <input 
            type="text" 
            v-model="searchQuery" 
            class="form-control search-drive-input" 
            placeholder="Search folders/files..."
          />
          <button v-if="searchQuery" class="btn btn-clear-search position-absolute top-50 end-0 translate-middle-y me-2" @click="searchQuery = ''">
            <i class="ti ti-x"></i>
          </button>
        </div>
      </div>

      <div class="d-flex align-items-center gap-2 justify-content-end filter-right-block">
        
        <div class="dropdown position-relative">
          <button 
            class="btn btn-outline-filter dropdown-toggle" 
            :class="{ 'filter-active': selectedTypeFilterLabel }"
            type="button" 
            @click.stop="toggleFilterDropdown('type')"
          >
            {{ selectedTypeFilterLabel ? selectedTypeFilterLabel : 'Type' }} <i class="ti ti-chevron-down ms-1 fs-6"></i>
          </button>
          <ul class="dropdown-menu shadow-sm filter-scrollable-menu d-block" v-if="activeFilterDropdown === 'type'" @click.stop>
            <li v-if="selectedTypeFilterLabel">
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

        <div class="dropdown position-relative">
          <button 
            class="btn btn-outline-filter dropdown-toggle" 
            :class="{ 'filter-active': selectedModified }"
            type="button" 
            @click.stop="toggleFilterDropdown('modified')"
          >
            {{ selectedModified ? selectedModified : 'Modified' }} <i class="ti ti-chevron-down ms-1 fs-6"></i>
          </button>
          <div class="dropdown-menu shadow-sm p-0 modified-custom-menu d-block" v-if="activeFilterDropdown === 'modified'" @click.stop>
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

        <div class="dropdown position-relative">
          <button 
            class="btn btn-outline-filter dropdown-toggle" 
            :class="{ 'filter-active': selectedSource }"
            type="button" 
            @click.stop="toggleFilterDropdown('source')"
          >
            {{ selectedSource ? selectedSource : 'Source' }} <i class="ti ti-chevron-down ms-1 fs-6"></i>
          </button>
          <ul class="dropdown-menu shadow-sm d-block" v-if="activeFilterDropdown === 'source'" @click.stop>
            <li v-if="selectedSource">
              <a class="dropdown-item text-danger fw-medium" href="#" @click.prevent="selectedSource = ''">
                <i class="ti ti-x me-2"></i> Clear Filter
              </a>
            </li>
            <li v-for="source in sourceOptions" :key="source.label">
              <a class="dropdown-item d-flex align-items-center gap-2" href="#" @click.prevent="selectedSource = source.label">
                <img :src="source.img" width="18" height="18" alt="source-icon" /> {{ source.label }}
              </a>
            </li>
          </ul>
        </div>

      </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
      <div class="breadcrumb-drive m-0 d-flex align-items-center flex-wrap">
        <span class="breadcrumb-link breadcrumbHover" @click.stop="goRoot">My Drive</span>
        <span v-for="folder in folderStack" :key="folder.id" class="d-flex align-items-center">
          <span class="mx-2 text-muted-custom"><i class="fas fa-angle-right"></i></span>
          <span class="breadcrumb-link breadcrumbHover">{{ folder.name }}</span>
        </span>
      </div>

      <div class="position-relative">
        <button class="btn btn-new-folder shadow-sm" @click.stop="toggleNewMenu">
          <i class="ti ti-plus me-1"></i> New Folder
        </button>

        <ul v-if="showNewMenu" class="dropdown-menu shadow-sm d-block new-menu" @click.stop>
          <li>
            <a class="dropdown-item" href="#" @click.prevent.stop="openCreateModal">
              <i class="ti ti-folder-plus me-2"></i> New Folder
            </a>
          </li>
          <li>
            <a class="dropdown-item" href="#" @click.prevent.stop="triggerFileInput">
              <i class="ti ti-upload me-2"></i> File Upload
            </a>
          </li>
        </ul>
        <input type="file" ref="fileInput" class="d-none" @change="uploadFile" />
      </div>
    </div>

    <div v-if="!currentFolderId">

      <div class="mb-5">
        <div class="suggestion-section-header mb-3" @click.stop="showSuggestFolders = !showSuggestFolders" style="cursor:pointer; font-weight: 500;">
          <span>Suggested Folders</span>
          <i class="ti ms-2" :class="showSuggestFolders ? 'ti-chevron-up' : 'ti-chevron-down'"></i>
        </div>

        <div v-if="showSuggestFolders" class="folder-grid">
          <div v-for="folder in filteredSuggestedFolders" :key="'sug-folder-' + folder.id" class="folder-card" @click.stop="enterFolder(folder)">
            <div class="d-flex align-items-center justify-content-between w-100">
              <div class="d-flex align-items-center text-truncate gap-3">
                <i class="ti ti-folder-filled folder-card-icon"></i>
                <span class="folder-card-name text-truncate" :title="folder.name">{{ folder.name }}</span>
              </div>
              
              <div class="position-relative flex-shrink-0">
                <button class="btn btn-sm btn-dots-folder" @click.stop="toggleDropdown('sug-folder-', folder.id)">
                  <i class="ti ti-dots-vertical"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm d-block text-start" v-if="activeDropdown === 'sug-folder-' + folder.id" @click.stop>
                  <li><a class="dropdown-item" href="#" @click.prevent.stop="openShareModal(folder, 'folder')"><i class="ti ti-share me-2"></i> Share</a></li>
                  <li><a class="dropdown-item" href="#" @click.prevent.stop="openRenameModal(folder, 'folder')"><i class="ti ti-edit me-2"></i> Rename</a></li>
                  <li><a class="dropdown-item" href="#" @click.prevent.stop="downloadFolder(folder)"><i class="ti ti-download me-2"></i> Download</a></li>
                  <li><hr class="dropdown-divider"></li>
                  <li><a class="dropdown-item text-danger" href="#" @click.prevent.stop="triggerTrashModal(folder, 'folder')"><i class="ti ti-trash me-2"></i> Move to Trash</a></li>
                </ul>
              </div>
            </div>
          </div>
          
          <div v-if="!filteredSuggestedFolders.length" class="text-muted py-2 ps-2" style="font-size: 14px;">
            No matching folders found
          </div>
        </div>
      </div>

      <div class="mb-4">
        <p class="suggestion-label mb-3" style="font-weight: 500;">Suggested Files</p>
        <div class="drive-table-wrapper">
          <table class="drive-table">
            <thead>
              <tr>
                <th style="width: 40%;">Name</th>
                <th style="width: 35%;">Reason suggested</th>
                <th style="width: 20%;">Location</th>
                <th style="width: 5%;" class="text-end"></th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="file in filteredSuggestedFiles" :key="'sug-file-' + file.id">
                <td class="name-cell" @click.stop="openPreview(file)">
                  <i :class="getFileIcon(file)" class="file-icon-table"></i>
                  <span class="text-truncate" style="max-width: 320px;">{{ file.original_name || file.name }}</span>
                </td>
                <td class="text-muted-custom text-capitalize-first">
                  {{ getReasonSuggested(file) }}
                </td>
                <td>
                  <span class="location-badge">
                    <i class="ti ti-folder me-1"></i> {{ file.folder?.name || 'My Drive' }}
                  </span>
                </td>
                <td class="text-end position-relative">
                  <button class="btn btn-sm btn-dots" @click.stop="toggleDropdown('sug-file-', file.id)">
                    <i class="ti ti-dots-vertical"></i>
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end shadow-sm d-block" v-if="activeDropdown === 'sug-file-' + file.id" @click.stop>
                    <li><a class="dropdown-item" href="#" @click.prevent.stop="openPreview(file)"><i class="ti ti-eye me-2"></i> Preview</a></li>
                    <li><a class="dropdown-item" href="#" @click.prevent.stop="openShareModal(file, 'file')"><i class="ti ti-share me-2"></i> Share</a></li>
                    <li><a class="dropdown-item" href="#" @click.prevent.stop="openRenameModal(file, 'file')"><i class="ti ti-edit me-2"></i> Rename</a></li>
                    <li><a class="dropdown-item" href="#" @click.prevent.stop="downloadFile(file)"><i class="ti ti-download me-2"></i> Download</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="#" @click.prevent.stop="triggerTrashModal(file, 'file')"><i class="ti ti-trash me-2"></i> Move to Trash</a></li>
                  </ul>
                </td>
              </tr>
              <tr v-if="!filteredSuggestedFiles.length">
                <td colspan="4" class="text-center text-muted-custom py-4 fs-6">No matching files found</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

    </div>

    <div v-if="currentFolderId">
      
      <div class="mb-5" v-if="filteredMyFolders.length">
        <p class="suggestion-label mb-3" style="font-weight: 500;">Folders</p>
        <div class="folder-grid">
          <div v-for="folder in filteredMyFolders" :key="'folder-' + folder.id" class="folder-card" @click.stop="enterFolder(folder)">
            <div class="d-flex align-items-center justify-content-between w-100">
              <div class="d-flex align-items-center text-truncate gap-3">
                <i class="ti ti-folder-filled folder-card-icon"></i>
                <span class="folder-card-name text-truncate" :title="folder.name">{{ folder.name }}</span>
              </div>
              <div class="position-relative flex-shrink-0">
                <button class="btn btn-sm btn-dots-folder" @click.stop="toggleDropdown('folder-', folder.id)">
                  <i class="ti ti-dots-vertical"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm d-block text-start" v-if="activeDropdown === 'folder-' + folder.id" @click.stop>
                  <li><a class="dropdown-item" href="#" @click.prevent.stop="openShareModal(folder, 'folder')"><i class="ti ti-share me-2"></i> Share</a></li>
                  <li><a class="dropdown-item" href="#" @click.prevent.stop="openRenameModal(folder, 'folder')"><i class="ti ti-edit me-2"></i> Rename</a></li>
                  <li><a class="dropdown-item" href="#" @click.prevent.stop="downloadFolder(folder)"><i class="ti ti-download me-2"></i> Download</a></li>
                  <li><hr class="dropdown-divider"></li>
                  <li><a class="dropdown-item text-danger" href="#" @click.prevent.stop="triggerTrashModal(folder, 'folder')"><i class="ti ti-trash me-2"></i> Move to Trash</a></li>
                </ul>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="mb-4">
        <p class="suggestion-label mb-3" v-if="filteredMyFolders.length" style="font-weight: 500;">Files</p>
        <div class="drive-table-wrapper">
          <table class="drive-table">
            <thead>
              <tr>
                <th>Name</th>
                <th>Owner</th>
                <th>Date modified</th>
                <th>File size</th>
                <th class="text-end"></th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="file in filteredFiles" :key="'file-' + file.id">
                <td class="name-cell" @click.stop="openPreview(file)">
                  <i :class="getFileIcon(file)" class="file-icon-table"></i>
                  <span class="text-truncate" style="max-width: 320px;">{{ file.original_name || file.name }}</span>
                </td>
                <td class="text-secondary-label">{{ file.owner?.name || 'me' }}</td>
                <td class="text-secondary-label">{{ formatDate(file.updated_at) }}</td>
                <td class="text-secondary-label">{{ formatSize(file.size) }}</td>
                <td class="text-end position-relative">
                  <button class="btn btn-sm btn-dots" @click.stop="toggleDropdown('file-', file.id)">
                    <i class="ti ti-dots-vertical"></i>
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end shadow-sm d-block" v-if="activeDropdown === 'file-' + file.id" @click.stop>
                    <li><a class="dropdown-item" href="#" @click.prevent.stop="openPreview(file)"><i class="ti ti-eye me-2"></i> Preview</a></li>
                    <li><a class="dropdown-item" href="#" @click.prevent.stop="openShareModal(file, 'file')"><i class="ti ti-share me-2"></i> Share</a></li>
                    <li><a class="dropdown-item" href="#" @click.prevent.stop="openRenameModal(file, 'file')"><i class="ti ti-edit me-2"></i> Rename</a></li>
                    <li><a class="dropdown-item" href="#" @click.prevent.stop="downloadFile(file)"><i class="ti ti-download me-2"></i> Download</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="#" @click.prevent.stop="triggerTrashModal(file, 'file')"><i class="ti ti-trash me-2"></i> Move to Trash</a></li>
                  </ul>
                </td>
              </tr>
              <tr v-if="!filteredMyFolders.length && !filteredFiles.length">
                <td colspan="5" class="text-center text-muted-custom py-5 fs-6">No folders or files here</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div v-if="showCreateModal" class="modal-backdrop-custom" @click.self="showCreateModal = false">
      <div class="modal-box shadow-lg animated scaleIn" @click.stop>
        <h5 class="modal-drive-title mb-3">New folder</h5>
        <input v-model="newFolderName" type="text" class="form-control drive-modal-input mb-4" placeholder="Untitled folder" @keyup.enter="createFolder" ref="createInput" />
        <div class="d-flex justify-content-end gap-2">
          <button class="btn btn-drive-text" @click="showCreateModal = false">Cancel</button>
          <button class="btn btn-drive-primary" @click="createFolder">Create</button>
        </div>
      </div>
    </div>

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

    <div v-if="showShareModal" class="modal-backdrop-custom" @click.self="showShareModal = false">
      <div class="modal-box modal-box-share shadow-lg animated scaleIn" @click.stop>
        <div class="d-flex align-items-center gap-2 mb-1">
          <i class="ti ti-users text-primary fs-4"></i>
          <h5 class="modal-drive-title mb-0">Share "{{ selectedItemName }}"</h5>
        </div>
        <p class="text-muted-custom mb-4" style="font-size: 13px; padding-left: 26px;">Provide specific access to users</p>
        <select v-model="shareForm.email" class="form-select drive-modal-input mb-3">
          <option value="">-- Choose User --</option>
          <option v-for="user in systemUsers" :key="user.id" :value="user.email">
            {{ user.name }} — {{ user.email }}
          </option>
        </select>
        <select v-model="shareForm.permission_type" class="form-select drive-modal-input mb-4">
          <option value="viewer">Viewer</option>
          <option value="downloader">Downloader</option>
          <option value="editor">Editor</option>
        </select>
        <div class="d-flex justify-content-end gap-2">
          <button class="btn btn-drive-text" @click="showShareModal = false">Cancel</button>
          <button class="btn btn-drive-primary" @click="submitShare" :disabled="!shareForm.email">Share</button>
        </div>
      </div>
    </div>

    <div v-if="showTrashModal" class="modal-backdrop-custom" @click.self="showTrashModal = false">
      <div class="modal-box shadow-lg animated scaleIn" style="width: 450px;" @click.stop>
        <div class="d-flex align-items-start gap-3">
          <div class="trash-icon-circle-wrapper">
            <i class="ti ti-trash text-danger fs-4"></i>
          </div>
          <div class="flex-grow-1">
            <h5 class="modal-drive-title mb-2" style="font-weight: 500; font-size: 17px;">Move to trash?</h5>
            <p class="text-muted-custom mb-0" style="font-size: 13.5px; line-height: 1.5;">
              <strong>"{{ selectedItemName }}"</strong> will be moved to trash.
            </p>
          </div>
        </div>
        <div class="d-flex justify-content-end gap-2 mt-4">
          <button class="btn btn-drive-text" @click="showTrashModal = false">Cancel</button>
          <button class="btn btn-drive-danger" @click="submitMoveToTrash">Move to trash</button>
        </div>
      </div>
    </div>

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

  </div>
</template>

<script setup>
import { ref, computed, onMounted, nextTick } from 'vue';
import axios from 'axios';
import * as XLSX from "xlsx";
import { useToast } from '../../composables/useToast'; 
const { showSuccess, showError, showLoading, hideLoading } = useToast();
const excelData = ref([]);
const excelHeaders = ref([]);

// Suggestions Lists
const suggestionFolders = ref([]);
const suggestionFiles = ref([]);
const showSuggestFolders = ref(true);

// Core UI States
const searchQuery = ref('');
const showNewMenu = ref(false);
const showPreviewModal = ref(false);
const previewFile = ref(null);

// Selected Filters States
const selectedTypeFilterLabel = ref('');
const selectedModified = ref('');
const selectedSource = ref('');
const activeFilterDropdown = ref(null);

// Configurations Data
const typeOptions = ref([
  { label: 'Folders', icon: 'ti ti-folder text-secondary' },
  { label: 'Documents', icon: 'ti ti-file-text text-primary' },
  { label: 'Spreadsheets', icon: 'ti ti-table text-success' },
  { label: 'Photos & Images', icon: 'ti ti-photo text-danger' },
  { label: 'PDFs', icon: 'ti ti-file-type-pdf text-danger' }
]);

const modifiedOptions = ref(['Today', 'Last 7 days', 'Last 30 days', 'This year (2026)']);

const sourceOptions = ref([
  { label: 'Gmail', img: 'https://cdn-icons-png.flaticon.com/512/732/732200.png' },
  { label: 'Meet', img: 'https://cdn-icons-png.flaticon.com/512/9375/9375306.png' }
]);

// Collections Data
const myFolders = ref([]);
const sharedFolders = ref([]);
const files = ref([]);
const systemUsers = ref([]);

// Trackers Navigation States
const currentFolderId = ref(null);
const folderStack = ref([]);
const isOpeningFolder = ref(false);

// Modals Trigger Controller
const showCreateModal = ref(false);
const showRenameModal = ref(false);
const showShareModal = ref(false);
const showTrashModal = ref(false);

// Input values
const newFolderName = ref('');
const renameName = ref('');
const selectedItem = ref(null);
const selectedType = ref('');
const activeDropdown = ref(null);

// DOM Target Nodes
const createInput = ref(null);
const renameInput = ref(null);
const fileInput = ref(null);

const shareForm = ref({ email: '', permission_type: 'viewer' });

const selectedItemName = computed(() => {
  if (!selectedItem.value) return '';
  return selectedItem.value.original_name || selectedItem.value.name || '';
});

onMounted(() => {
  fetchSuggestions();
  fetchFolders();
  fetchSystemUsers();
});

// Dropdowns and Filters Event Logic
const toggleFilterDropdown = (filterName) => {
  showNewMenu.value = false;
  activeDropdown.value = null;
  activeFilterDropdown.value = activeFilterDropdown.value === filterName ? null : filterName;
};

const selectTypeFilter = (label) => {
  selectedTypeFilterLabel.value = label;
  activeFilterDropdown.value = null;
};

const selectModifiedFilter = (time) => {
  selectedModified.value = time;
};

const clearModifiedFilter = () => {
  selectedModified.value = '';
  activeFilterDropdown.value = null;
};

const toggleDropdown = (prefix, id) => {
  showNewMenu.value = false;
  activeFilterDropdown.value = null;
  const targetKey = prefix + id;
  activeDropdown.value = activeDropdown.value === targetKey ? null : targetKey;
};

const toggleNewMenu = () => {
  activeDropdown.value = null;
  activeFilterDropdown.value = null;
  showNewMenu.value = !showNewMenu.value;
};

const closeAllDropdowns = () => {
  activeDropdown.value = null;
  showNewMenu.value = false;
  activeFilterDropdown.value = null;
};

// Suggestions Endpoint Loader
const fetchSuggestions = async () => {
  try {
    const response = await axios.get('/backend/activity/suggestions');
    const data = response.data || {};
    suggestionFolders.value = data.my_folders || [];
    suggestionFiles.value = data.files || [];
  } catch (error) {
    console.error('Error fetching suggestions:', error);
  }
};

// Preview Manager
const openPreview = async (file) => {
  previewFile.value = file;
  showPreviewModal.value = true;
  try {
    await axios.post('/backend/activity/log', { drive_file_id: file.id, action_type: 'opened' });
  } catch (err) {
    console.error(err);
  }
  const type = getFileType(file);
  if (type === 'excel' || type === 'csv') await loadExcel(file);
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

const getFileUrl = (file) => `/backend/files/download/${file.id}`;

// API Operations Fetching
const fetchFolders = async () => {
  try {
    const response = await axios.get('/backend/folders', {
      params: { parent_id: currentFolderId.value }
    });
    myFolders.value = response.data.my_folders || [];
    sharedFolders.value = response.data.shared_folders || [];
    files.value = response.data.files || [];
  } catch (error) {
    console.error('Error fetching folders:', error);
  }
};

const fetchSystemUsers = async () => {
  try {
    const response = await axios.get('/backend/users-list');
    systemUsers.value = response.data || [];
  } catch (error) {
    console.error('Error fetching users:', error);
  }
};

const triggerFileInput = () => {
  showNewMenu.value = false;
  fileInput.value?.click();
};

const uploadFile = async (event) => {
  const file = event.target.files[0];
  if (!file) return;
  const formData = new FormData();
  formData.append('file', file);
  if (currentFolderId.value) formData.append('folder_id', currentFolderId.value);
  showLoading('Uploading file...');
  try {
    const response = await axios.post('/backend/files/upload', formData, {
      headers: { 'Content-Type': 'multipart/form-data' }
    });
    files.value.push(response.data);
    event.target.value = '';
    hideLoading();                              
    showSuccess('File uploaded successfully'); 
  } catch (error) {
    hideLoading();                          
    showError(error.response?.data?.message || 'File upload failed');
  }
};

// Router-like Directory Navigation Control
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
  try {
    await axios.post('/backend/activity/log', { folder_id: folder.id, action_type: 'opened' });
  } catch (err) {
    console.error(err);
  }
  await fetchFolders();
  setTimeout(() => { isOpeningFolder.value = false; }, 300);
};

const goBack = () => {
  closeAllDropdowns();
  folderStack.value.pop();
  const previousFolder = folderStack.value[folderStack.value.length - 1];
  currentFolderId.value = previousFolder ? previousFolder.id : null;
  searchQuery.value = '';
  fetchFolders();
};

const goRoot = () => {
  closeAllDropdowns();
  currentFolderId.value = null;
  folderStack.value = [];
  searchQuery.value = '';
  fetchFolders();
};

// Modal Forms Handler
const openCreateModal = () => {
  closeAllDropdowns();
  newFolderName.value = '';
  showCreateModal.value = true;
  nextTick(() => { createInput.value?.focus(); });
};

const getReasonSuggested = (file) => {
  if (!file) return '—';
  const action = file.last_action || 'modified';
  const user = file.updater?.name || 'You';
  
  let timeStr = '';
  if (file.updated_at) {
    const d = new Date(file.updated_at);
    timeStr = d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
  }

  if (action === 'opened') return `${user} opened • ${timeStr || formatDate(file.updated_at)}`;
  if (action === 'created') return `${user} created • ${timeStr || formatDate(file.updated_at)}`;
  return `${user} modified • ${timeStr || formatDate(file.updated_at)}`;
};

const createFolder = async () => {
  if (!newFolderName.value.trim()) return;

  showLoading('Creating folder...'); 

  try {
    const response = await axios.post('/backend/folders', {
      name: newFolderName.value,
      parent_id: currentFolderId.value
    });

    showCreateModal.value = false;
    newFolderName.value = '';

    if (window.location.pathname === '/backend/mydrive') {
      myFolders.value.push(response.data);
      hideLoading();                              
      showSuccess('Folder created successfully');
    } else {
      window.location.href = '/backend/mydrive';
    }
  } catch (error) {
    hideLoading();                               
    showError(error.response?.data?.message || 'Something went wrong');
  }
};

const openRenameModal = (item, type) => {
  closeAllDropdowns();
  selectedItem.value = item;
  selectedType.value = type;
  renameName.value = item.original_name || item.name;
  showRenameModal.value = true;
  nextTick(() => { renameInput.value?.focus(); renameInput.value?.select(); });
};

const submitRename = async () => {
  if (!selectedItem.value || !renameName.value.trim()) return;

  showLoading('Renaming...');

  try {
    if (selectedType.value === 'folder') {
      await axios.post(`/backend/folders/${selectedItem.value.id}/rename`, { name: renameName.value });
      selectedItem.value.name = renameName.value;
    }
    if (selectedType.value === 'file') {
      await axios.post(`/backend/files/${selectedItem.value.id}/rename`, { name: renameName.value });
      selectedItem.value.name = renameName.value;
      selectedItem.value.original_name = renameName.value;
    }
    showRenameModal.value = false;
    hideLoading();                    
    showSuccess('Renamed successfully');    
  } catch (error) {
    hideLoading();                          
    showError(error.response?.data?.message || 'Failed to rename'); 
  }
};

const openShareModal = (item, type) => {
  closeAllDropdowns();
  selectedItem.value = item;
  selectedType.value = type;
  shareForm.value.email = '';
  shareForm.value.permission_type = 'viewer';
  showShareModal.value = true;
};

const submitShare = async () => {
  if (!selectedItem.value || !shareForm.value.email) return;

  showLoading('Sharing...');

  try {
    if (selectedType.value === 'folder') {
      await axios.post(`/backend/folders/${selectedItem.value.id}/share`, shareForm.value);
    }
    if (selectedType.value === 'file') {
      await axios.post(`/backend/files/${selectedItem.value.id}/share`, shareForm.value);
    }
    hideLoading();                       
    showSuccess('Shared successfully');  
    showShareModal.value = false;
  } catch (error) {
    hideLoading();                      
    showError(error.response?.data?.message || 'Failed to share');
  }
};

const triggerTrashModal = (item, type) => {
  closeAllDropdowns();
  selectedItem.value = item;
  selectedType.value = type;
  showTrashModal.value = true;
};

const submitMoveToTrash = async () => {
  if (!selectedItem.value) return;

  showLoading('Moving to trash...');

  try {
    if (selectedType.value === 'folder') {
      await axios.post(`/backend/folders/${selectedItem.value.id}/trash`);
      myFolders.value = myFolders.value.filter(f => f.id !== selectedItem.value.id);
      sharedFolders.value = sharedFolders.value.filter(f => f.id !== selectedItem.value.id);
      suggestionFolders.value = suggestionFolders.value.filter(f => f.id !== selectedItem.value.id);
    }
    if (selectedType.value === 'file') {
      await axios.post(`/backend/files/${selectedItem.value.id}/trash`);
      files.value = files.value.filter(f => f.id !== selectedItem.value.id);
      suggestionFiles.value = suggestionFiles.value.filter(f => f.id !== selectedItem.value.id);
    }
    showTrashModal.value = false;
    hideLoading();                             
    showSuccess('Moved to trash successfully'); 
  } catch (error) {
    hideLoading();                            
    showError(error.response?.data?.message || 'Failed to move item to trash');
  }
};

const downloadFolder = (folder) => {
  closeAllDropdowns();
  window.location.href = `/backend/folders/${folder.id}/download`;
};

const downloadFile = (file) => {
  closeAllDropdowns();
  window.location.href = `/backend/files/download/${file.id}`;
};

// Transformers Content Helpers
const formatDate = (date) => {
  if (!date) return '—';
  const d = new Date(date);
  const today = new Date();
  if (d.toDateString() === today.toDateString()) {
    return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
  }
  return d.toLocaleDateString([], { month: 'short', day: 'numeric', year: 'numeric' });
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

// Computed Sync Advanced Filters
const filteredSuggestedFolders = computed(() => {
  return suggestionFolders.value.filter(folder => {
    const matchesSearch = folder.name.toLowerCase().includes(searchQuery.value.toLowerCase());
    const matchesType = !selectedTypeFilterLabel.value || selectedTypeFilterLabel.value === 'Folders';
    return matchesSearch && matchesType;
  });
});

const filteredSuggestedFiles = computed(() => {
  return suggestionFiles.value.filter(file => {
    const fileName = (file.original_name || file.name || '').toLowerCase();
    const matchesSearch = fileName.includes(searchQuery.value.toLowerCase());
    
    let matchesType = true;
    if (selectedTypeFilterLabel.value) {
      const type = getFileType(file);
      if (selectedTypeFilterLabel.value === 'Folders') matchesType = false;
      if (selectedTypeFilterLabel.value === 'Documents' && type !== 'word') matchesType = false;
      if (selectedTypeFilterLabel.value === 'Spreadsheets' && type !== 'excel' && type !== 'csv') matchesType = false;
      if (selectedTypeFilterLabel.value === 'Photos & Images' && type !== 'image') matchesType = false;
      if (selectedTypeFilterLabel.value === 'PDFs' && type !== 'pdf') matchesType = false;
    }
    return matchesSearch && matchesType;
  });
});

const filteredMyFolders = computed(() => {
  return myFolders.value.filter(folder => {
    const matchesSearch = folder.name.toLowerCase().includes(searchQuery.value.toLowerCase());
    const matchesType = !selectedTypeFilterLabel.value || selectedTypeFilterLabel.value === 'Folders';
    return matchesSearch && matchesType;
  });
});

const filteredFiles = computed(() => {
  return files.value.filter(file => {
    const fileName = (file.original_name || file.name || '').toLowerCase();
    const matchesSearch = fileName.includes(searchQuery.value.toLowerCase());
    
    let matchesType = true;
    if (selectedTypeFilterLabel.value) {
      const type = getFileType(file);
      if (selectedTypeFilterLabel.value === 'Folders') matchesType = false;
      if (selectedTypeFilterLabel.value === 'Documents' && type !== 'word') matchesType = false;
      if (selectedTypeFilterLabel.value === 'Spreadsheets' && type !== 'excel' && type !== 'csv') matchesType = false;
      if (selectedTypeFilterLabel.value === 'Photos & Images' && type !== 'image') matchesType = false;
      if (selectedTypeFilterLabel.value === 'PDFs' && type !== 'pdf') matchesType = false;
    }
    return matchesSearch && matchesType;
  });
});
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap');

.drive-container {
  font-size: 15px;
  background: #ffffff;
  border-radius: 16px;
  padding-bottom: 220px;
  overflow: visible;
  font-family: 'Roboto', Roboto, Arial, sans-serif;
  color: #1f1f1f;
  -webkit-font-smoothing: antialiased;
}

/* Header Utilities */
.border-bottom-clean {
  border-bottom: 1px solid #e3e3e3;
}

.header-left-block {
  min-width: 120px;
}

.welcome_drive h3 {
  font-size: 22px;
  font-weight: 400;
  color: #1f1f1f;
}

.btn-back-folder {
  background: transparent;
  border: none;
  color: #444746;
  font-size: 18px;
  padding: 6px;
  width: 36px;
  height: 36px;
  border-radius: 50%;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  transition: background-color 0.2s;
}

.btn-back-folder:hover {
  background-color: #f1f3f4;
}

.search-middle-block {
  max-width: 680px;
}

.search-input-wrapper {
  width: 100%;
}

.search-drive-input {
  background-color: #edf2fa9e;
  border: 1px solid transparent;
  border-radius: 24px;
  padding: 11px 16px 11px 54px;
  font-size: 15px;
  color: #1f1f1f;
  transition: background-color 0.15s, box-shadow 0.15s;
}

.search-drive-input:focus {
  background-color: #ffffff;
  box-shadow: 0 1px 2px 0 rgba(60,64,67,0.3), 0 1px 3px 1px rgba(60,64,67,0.15);
  border-color: transparent;
  outline: none;
}

.search-icon-inside {
  font-size: 19px;
  left: 20px;
}

.btn-clear-search {
  background: transparent;
  border: none;
  color: #5f6368;
  padding: 4px 8px;
  transition: color 0.2s;
}

.btn-clear-search:hover {
  color: #1f1f1f;
}

/* Filter Dropdown Layouts */
.filter-right-block {
  min-width: 250px;
}

.btn-outline-filter {
  background: transparent;
  border: 1px solid #747775;
  color: #444746;
  border-radius: 8px;
  padding: 6px 14px;
  font-size: 14px;
  font-weight: 500;
  transition: background 0.2s;
}

.btn-outline-filter:hover {
  background: #f1f3f4;
}

.filter-active {
  background-color: #c2e7ff !important;
  border-color: transparent !important;
  color: #001d35 !important;
}

.filter-scrollable-menu {
  max-height: 350px;
  overflow-y: auto;
}

.modified-custom-menu {
  min-width: 250px;
}

.bg-light-footer {
  background-color: #f8f9fa;
  border-radius: 0 0 8px 8px;
}

/* Breadcrumbs Section */
.breadcrumbHover {
  padding: 4px 12px;
  font-size: 16px;
  font-weight: 400;
  border-radius: 16px;
  cursor: pointer;
  transition: background 0.2s;
}

.breadcrumbHover:hover {
  background: #efeded;
}

.breadcrumb-link {
  font-size: 16px;
  font-weight: 500;
}

/* Buttons Styles */
.btn-new-folder {
  background: #ffffff;
  color: #1a73e8;
  border: 1px solid #dadce0;
  border-radius: 24px;
  padding: 10px 24px;
  font-size: 14px;
  font-weight: 500;
  letter-spacing: .25px;
  box-shadow: 0 1px 2px 0 rgba(60,64,67,0.15);
  transition: background 0.2s, box-shadow 0.2s;
}

.btn-new-folder:hover {
  background: #f8fafd;
  box-shadow: 0 1px 3px rgba(60,64,67,0.2), 0 2px 6px rgba(60,64,67,0.15);
  border-color: #d2e3fc;
}

.new-menu {
  position: absolute;
  top: 115%;
  right: 0;
  min-width: 200px;
  z-index: 99999;
  border: none;
  border-radius: 8px;
  background: #ffffff;
  box-shadow: 0 1px 3px 0 rgba(60,64,67,0.3), 0 4px 8px 3px rgba(60,64,67,0.15);
}

/* Suggested Folders Grid Design */
.suggestion-section-header {
  font-size: 15px;
  color: #444746;
}

.folder-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
  gap: 16px;
}

.folder-card {
  background: #f0f4f9;
  border-radius: 12px;
  padding: 14px 16px;
  display: flex;
  align-items: center;
  cursor: pointer;
  transition: background 0.15s;
}

.folder-card:hover {
  background: #e1e9f5;
}

.folder-card-icon {
  font-size: 24px;
  color: #ffc021;
}

.folder-card-name {
  font-size: 14px;
  font-weight: 500;
  color: #1f1f1f;
}

.btn-dots-folder {
  background: transparent;
  border: none;
  color: #444746;
  border-radius: 50%;
  width: 32px;
  height: 32px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.btn-dots-folder:hover {
  background: rgba(60,64,67,0.1);
}

.location-badge {
  background: #f1f3f4;
  padding: 6px 12px;
  border-radius: 16px;
  font-size: 12.5px;
  color: #444746;
}

/* Main Core Drive Tables */
.drive-table-wrapper {
  width: 100%;
  overflow: visible;
}

.drive-table {
  width: 100%;
  border-collapse: collapse;
  background: #ffffff;
}

.drive-table thead tr {
  border-bottom: 1px solid #c4c7c5;
}

.drive-table th {
  font-size: 14px; 
  font-weight: 500;
  color: #444746;
  padding: 14px 20px;
  text-align: left;
}

.drive-table tbody tr {
  border-bottom: 1px solid #e3e3e3;
  height: 56px; 
}

.drive-table tbody tr:hover {
  background: #f1f3f4;
}

.drive-table td {
  padding: 12px 20px;
  font-size: 14px; 
  font-weight: 400;
  color: #1f1f1f;
  vertical-align: middle;
}

.name-cell {
  display: flex;
  align-items: center;
  gap: 16px;
  font-size: 15px; 
  cursor: pointer;
}

.file-icon-table {
  font-size: 22px; 
  flex-shrink: 0;
}

.btn-dots {
  width: 36px; 
  height: 36px;
  border-radius: 50%;
  background: transparent;
  border: none;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  color: #444746;
}

.btn-dots:hover {
  background: rgba(60,64,67,0.1);
}

.dropdown-menu {
  position: absolute;
  top: 100%;
  right: 0;
  z-index: 99999;
  border: none;
  border-radius: 8px;
  min-width: 220px;
  background: #ffffff;
  box-shadow: 0 1px 3px rgba(60,64,67,0.3), 0 4px 8px 3px rgba(60,64,67,0.15) !important;
  padding: 6px 0;
}

.dropdown-item {
  padding: 8px 20px; 
  font-size: 14px;
  color: #1f1f1f;
}

.dropdown-item:hover {
  background-color: #f1f3f4;
}

/* Modals layout rules */
.modal-backdrop-custom {
  position: fixed;
  inset: 0;
  background: rgba(32,33,36,.4);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 2000;
}

.modal-box {
  background: #ffffff;
  width: 450px; 
  padding: 24px;
  border-radius: 12px;
  box-shadow: 0 10px 35px rgba(0,0,0,.2);
}

.modal-drive-title {
  font-size: 20px; 
  font-weight: 500;
  color: #202124;
}

.drive-modal-input {
  border: 1px solid #dadce0;
  border-radius: 8px;
  padding: 10px 14px;
  font-size: 15px; 
  color: #202124;
  width: 100%;
}

.drive-modal-input:focus {
  border-color: #1a73e8;
  box-shadow: 0 0 0 1px #1a73e8;
  outline: none;
}

.btn-drive-text {
  color: #1a73e8;
  font-size: 14px;
  font-weight: 500;
  padding: 8px 16px;
  background: transparent;
  border: none;
}

.btn-drive-primary {
  background: #1a73e8;
  color: #ffffff;
  border: none;
  border-radius: 6px;
  padding: 8px 20px;
  font-size: 14px;
  font-weight: 500;
}

.btn-drive-danger {
  background: #d93025;
  color: #ffffff;
  border: none;
  border-radius: 6px;
  padding: 8px 20px;
  font-size: 14px;
  font-weight: 500;
}

.trash-icon-circle-wrapper {
  background: #fce8e6;
  width: 44px;
  height: 44px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
}

.animated {
  animation-duration: .18s;
  animation-fill-mode: both;
}

@keyframes scaleIn {
  from { opacity: 0; transform: scale(.96); }
  to { opacity: 1; transform: scale(1); }
}

.scaleIn {
  animation-name: scaleIn;
}

/* Custom Preview Backdrop Details */
.preview-backdrop {
  position: fixed;
  inset: 0;
  background: rgba(30, 30, 30, 0.92);
  display: flex;
  flex-direction: column;
  z-index: 3000;
}

.preview-header {
  height: 60px;
  background: rgba(0, 0, 0, 0.4);
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 24px;
  border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.preview-filename {
  font-size: 15px;
  color: #ffffff;
}

.btn-preview-close {
  background: transparent;
  border: none;
  color: #e3e3e3;
  font-size: 22px;
  width: 40px;
  height: 40px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: background 0.2s;
}

.btn-preview-close:hover {
  background: rgba(255, 255, 255, 0.1);
  color: #ffffff;
}

.preview-body {
  flex-grow: 1;
  padding: 24px;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
}

.preview-content-card {
  background: #ffffff;
  width: 90%;
  height: 100%;
  border-radius: 12px;
  overflow: hidden;
  display: flex;
  flex-direction: column;
}

.preview-frame {
  width: 100%;
  height: 100%;
  border: none;
}

.preview-image-wrapper {
  width: 100%;
  height: 100%;
  background: #1e1e1e;
  display: flex;
  align-items: center;
  justify-content: center;
}

.preview-image {
  max-width: 100%;
  max-height: 100%;
  object-fit: contain;
}

.excel-preview-wrapper {
  width: 100%;
  height: 100%;
  overflow: auto;
  background: #f8f9fa;
}

.excel-table {
  width: 100%;
  border-collapse: separate;
  border-spacing: 0;
  font-size: 13px;
}

.excel-table th {
  background: #f1f3f4;
  color: #5f6368;
  font-weight: normal;
  text-align: center;
  padding: 8px 12px;
  border-right: 1px solid #c4c7c5;
  border-bottom: 2px solid #dadce0;
  position: sticky;
  top: 0;
  z-index: 10;
}

.excel-table td {
  padding: 6px 12px;
  border-right: 1px solid #e0e0e0;
  border-bottom: 1px solid #e0e0e0;
  color: #202124;
  background: #ffffff;
  white-space: nowrap;
}

.excel-row-num {
  background: #f1f3f4 !important;
  color: #70757a;
  text-align: center;
  font-size: 11px;
  width: 40px;
  position: sticky;
  left: 0;
  z-index: 5;
  border-right: 2px solid #dadce0 !important;
}

.excel-table tbody tr:hover td {
  background: #e8f0fe;
}

.preview-unsupported {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  height: 100%;
  color: #5f6368;
}

:global(.my-toast-spinner) {
  width: 18px;
  height: 18px;
  border: 2.5px solid rgba(255, 255, 255, 0.25);
  border-top-color: #ffffff;
  border-radius: 50%;
  margin-right: 10px;
  flex-shrink: 0;
  animation: my-toast-spin 0.7s linear infinite;
}

:global(.my-custom-toast) {
  display: flex !important;
  align-items: center !important;
}

@keyframes my-toast-spin {
  to { transform: rotate(360deg); }
}
</style>