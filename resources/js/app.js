import './bootstrap';
import { initAjaxFilters } from './ajax-filter';
import { addPasswordToggles, autoGrowTextareas, confirmBulkStatus, confirmStatusChange, editCriteriaRows, enhanceResumeUpload, markScrollableAreas, preventDoubleSubmit, showSelectionActions, startBackgroundAnalysis, stickyApplyButton, toggleInterviewFields } from './ui-enhancements';

initAjaxFilters();
addPasswordToggles();
toggleInterviewFields();
confirmStatusChange();
confirmBulkStatus();
preventDoubleSubmit();
startBackgroundAnalysis();
editCriteriaRows();
autoGrowTextareas();
showSelectionActions();
enhanceResumeUpload();
stickyApplyButton();
markScrollableAreas();
