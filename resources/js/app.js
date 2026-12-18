import $ from 'jquery';
import { confirmDialog, toast } from './core/ui.js';
import './core/ajax.js';
import './core/layout.js';

// Global untuk konsol browser dan debugging. Skrip halaman sebaiknya mengimpor langsung:
//   import $ from 'jquery';
//   import { toast, confirmDialog } from '../core/ui.js';
window.$ = window.jQuery = $;
window.Sakti = { toast, confirm: confirmDialog };