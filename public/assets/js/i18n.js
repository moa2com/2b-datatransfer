/**
 * Internationalization (i18n) Management Module
 * 
 * Features:
 * - Auto-detect user language (Chinese for mainland China, English for other regions)
 * - Support language switching
 * - Persist language preference
 */

const I18n = (function() {
    const STORAGE_KEY = 'app_language';
    const DEFAULT_LANG = 'en';
    const SUPPORTED_LANGS = ['zh-CN', 'en'];
    
    // China mainland region codes
    const CHINA_REGIONS = ['CN', 'zh-CN', 'zh-Hans', 'zh-Hans-CN'];
    
    let currentLang = DEFAULT_LANG;
    let translations = {};
    let isLoaded = false;

    /**
     * Detect if user prefers Chinese language
     */
    function isChineseUser() {
        // 1. Check browser primary language
        const browserLang = (navigator.language || navigator.userLanguage || '').toLowerCase();
        
        // Any Chinese language (zh, zh-CN, zh-TW, zh-Hans, zh-Hant, etc.)
        if (browserLang.startsWith('zh')) {
            return true;
        }
        
        // 2. Check navigator.languages list
        const languages = navigator.languages || [];
        for (const lang of languages) {
            if (lang.toLowerCase().startsWith('zh')) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Get initial language
     */
    function getInitialLang() {
        // 1. Prefer user saved preference
        const savedLang = localStorage.getItem(STORAGE_KEY);
        if (savedLang && SUPPORTED_LANGS.includes(savedLang)) {
            return savedLang;
        }
        
        // 2. Auto-detect based on browser language
        return isChineseUser() ? 'zh-CN' : 'en';
    }

    /**
     * Load language file
     */
    async function loadLanguage(lang) {
        try {
            const response = await fetch(`assets/lang/${lang}.json`);
            if (!response.ok) {
                throw new Error(`Failed to load language file: ${lang}`);
            }
            translations = await response.json();
            currentLang = lang;
            isLoaded = true;
            return true;
        } catch (error) {
            console.error('Error loading language:', error);
            // If loading fails, try loading default language
            if (lang !== DEFAULT_LANG) {
                return loadLanguage(DEFAULT_LANG);
            }
            return false;
        }
    }

    /**
     * Get translated text
     * @param {string} key - Translation key, e.g. 'site.title' or 'nav.retrieve'
     * @param {object} params - Replacement parameters
     */
    function t(key, params = {}) {
        const keys = key.split('.');
        let value = translations;
        
        for (const k of keys) {
            if (value && typeof value === 'object' && k in value) {
                value = value[k];
            } else {
                console.warn(`Translation key not found: ${key}`);
                return key;
            }
        }
        
        if (typeof value !== 'string') {
            return key;
        }
        
        // Replace params {{param}}
        return value.replace(/\{\{(\w+)\}\}/g, (match, paramKey) => {
            return params[paramKey] !== undefined ? params[paramKey] : match;
        });
    }

    /**
     * Update all elements with data-i18n attribute
     */
    function updatePageTexts() {
        // Update text content
        document.querySelectorAll('[data-i18n]').forEach(el => {
            const key = el.getAttribute('data-i18n');
            const text = t(key);
            if (text !== key) {
                el.textContent = text;
            }
        });
        
        // Update placeholder
        document.querySelectorAll('[data-i18n-placeholder]').forEach(el => {
            const key = el.getAttribute('data-i18n-placeholder');
            const text = t(key);
            if (text !== key) {
                el.placeholder = text;
            }
        });
        
        // Update title attribute
        document.querySelectorAll('[data-i18n-title]').forEach(el => {
            const key = el.getAttribute('data-i18n-title');
            const text = t(key);
            if (text !== key) {
                el.title = text;
            }
        });
        
        // Update value attribute (for select options)
        document.querySelectorAll('[data-i18n-value]').forEach(el => {
            const key = el.getAttribute('data-i18n-value');
            const text = t(key);
            if (text !== key) {
                el.textContent = text;
            }
        });

        // Update page title
        document.title = t('site.title');
        
        // Update HTML lang attribute
        document.documentElement.lang = currentLang === 'zh-CN' ? 'zh-CN' : 'en';
        
        // Update language switcher button state
        updateLangSwitcher();
    }

    /**
     * Update language switcher button state
     */
    function updateLangSwitcher() {
        const switcher = document.getElementById('langSwitcher');
        if (switcher) {
            const zhBtn = switcher.querySelector('[data-lang="zh-CN"]');
            const enBtn = switcher.querySelector('[data-lang="en"]');
            
            if (zhBtn && enBtn) {
                zhBtn.classList.toggle('active', currentLang === 'zh-CN');
                enBtn.classList.toggle('active', currentLang === 'en');
            }
        }
    }

    /**
     * Switch language
     */
    async function setLanguage(lang) {
        if (!SUPPORTED_LANGS.includes(lang)) {
            console.warn(`Unsupported language: ${lang}`);
            return false;
        }
        
        if (lang === currentLang && isLoaded) {
            return true;
        }
        
        const success = await loadLanguage(lang);
        if (success) {
            localStorage.setItem(STORAGE_KEY, lang);
            updatePageTexts();
            
            // Dispatch custom event to notify other components of language change
            window.dispatchEvent(new CustomEvent('languageChanged', { 
                detail: { lang: currentLang } 
            }));
        }
        return success;
    }

    /**
     * Initialize
     */
    async function init() {
        const lang = getInitialLang();
        await loadLanguage(lang);
        updatePageTexts();
        return currentLang;
    }

    /**
     * Get current language
     */
    function getCurrentLang() {
        return currentLang;
    }

    /**
     * Check if Chinese
     */
    function isChinese() {
        return currentLang === 'zh-CN';
    }

    // Public API
    return {
        init,
        t,
        setLanguage,
        getCurrentLang,
        isChinese,
        updatePageTexts
    };
})();

// Export to global
window.I18n = I18n;
