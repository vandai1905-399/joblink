/**
 * controllers/AuthController.js - Xử lý chức năng và thực thi lệnh Đăng nhập, Đăng ký, Phân quyền Client
 */

/**
 * Kho lưu thông tin đăng nhập cục bộ trên trình duyệt (mã hóa AES-GCM bằng Web Crypto + IndexedDB,
 * có cơ chế dự phòng khi truy cập qua HTTP mạng nội bộ không có Web Crypto).
 * Chỉ kích hoạt khi người dùng tích chọn "Lưu mật khẩu trên trình duyệt".
 */
const BrowserCredentialVault = {
    STORAGE_KEY: 'joblink_saved_credentials_v1',
    DB_NAME: 'joblink_auth_vault_db',
    STORE_NAME: 'keys',
    KEY_ID: 'aes_gcm_key_v1',
    MAX_ACCOUNTS: 10,

    _bytesToBase64(bytes) {
        let binary = '';
        for (let i = 0; i < bytes.length; i++) {
            binary += String.fromCharCode(bytes[i]);
        }
        return btoa(binary);
    },

    _base64ToBytes(b64) {
        const binary = atob(b64);
        const bytes = new Uint8Array(binary.length);
        for (let i = 0; i < binary.length; i++) {
            bytes[i] = binary.charCodeAt(i);
        }
        return bytes;
    },

    _openKeyDb() {
        return new Promise((resolve, reject) => {
            if (!window.indexedDB) {
                reject(new Error('IndexedDB unavailable'));
                return;
            }
            const req = indexedDB.open(this.DB_NAME, 1);
            req.onupgradeneeded = () => {
                const db = req.result;
                if (!db.objectStoreNames.contains(this.STORE_NAME)) {
                    db.createObjectStore(this.STORE_NAME);
                }
            };
            req.onsuccess = () => resolve(req.result);
            req.onerror = () => reject(req.error || new Error('IndexedDB open error'));
        });
    },

    async _getCryptoKey() {
        if (!window.crypto || !window.crypto.subtle) {
            throw new Error('Web Crypto unavailable');
        }
        const db = await this._openKeyDb();
        try {
            const existingKey = await new Promise((resolve, reject) => {
                const tx = db.transaction(this.STORE_NAME, 'readonly');
                const getReq = tx.objectStore(this.STORE_NAME).get(this.KEY_ID);
                getReq.onsuccess = () => resolve(getReq.result || null);
                getReq.onerror = () => reject(getReq.error);
            });
            if (existingKey) {
                return existingKey;
            }

            const newKey = await window.crypto.subtle.generateKey(
                { name: 'AES-GCM', length: 256 },
                false,
                ['encrypt', 'decrypt']
            );
            await new Promise((resolve, reject) => {
                const tx = db.transaction(this.STORE_NAME, 'readwrite');
                const putReq = tx.objectStore(this.STORE_NAME).put(newKey, this.KEY_ID);
                putReq.onsuccess = () => resolve();
                putReq.onerror = () => reject(putReq.error);
            });
            return newKey;
        } finally {
            db.close();
        }
    },

    _xorTransform(dataBytes, saltBytes) {
        const seedStr = `${window.location.origin}|joblink_browser_vault_v1|`;
        const seedBytes = new TextEncoder().encode(seedStr);
        const mask = new Uint8Array(seedBytes.length + saltBytes.length);
        mask.set(seedBytes, 0);
        mask.set(saltBytes, seedBytes.length);

        const out = new Uint8Array(dataBytes.length);
        for (let i = 0; i < dataBytes.length; i++) {
            const m = mask[i % mask.length];
            const mix = (m ^ ((i * 31 + 17) & 0xff)) & 0xff;
            out[i] = dataBytes[i] ^ mix;
        }
        return out;
    },

    async _encryptPayload(payloadObj) {
        const plainBytes = new TextEncoder().encode(JSON.stringify(payloadObj));
        try {
            const key = await this._getCryptoKey();
            const iv = window.crypto.getRandomValues(new Uint8Array(12));
            const cipherBuf = await window.crypto.subtle.encrypt(
                { name: 'AES-GCM', iv },
                key,
                plainBytes
            );
            return JSON.stringify({
                v: 2,
                iv: this._bytesToBase64(iv),
                ct: this._bytesToBase64(new Uint8Array(cipherBuf))
            });
        } catch (cryptoErr) {
            const salt = new Uint8Array(16);
            if (window.crypto && window.crypto.getRandomValues) {
                window.crypto.getRandomValues(salt);
            } else {
                for (let i = 0; i < salt.length; i++) salt[i] = Math.floor(Math.random() * 256);
            }
            const obfuscated = this._xorTransform(plainBytes, salt);
            return JSON.stringify({
                v: 1,
                s: this._bytesToBase64(salt),
                d: this._bytesToBase64(obfuscated)
            });
        }
    },

    async _decryptPayload(rawString) {
        if (!rawString) return null;
        try {
            const parsed = JSON.parse(rawString);
            if (!parsed || typeof parsed !== 'object') return null;

            if (parsed.v === 2 && parsed.iv && parsed.ct) {
                const key = await this._getCryptoKey();
                const iv = this._base64ToBytes(parsed.iv);
                const ct = this._base64ToBytes(parsed.ct);
                const plainBuf = await window.crypto.subtle.decrypt(
                    { name: 'AES-GCM', iv },
                    key,
                    ct
                );
                const jsonStr = new TextDecoder().decode(plainBuf);
                return JSON.parse(jsonStr);
            }

            if (parsed.v === 1 && parsed.s && parsed.d) {
                const salt = this._base64ToBytes(parsed.s);
                const data = this._base64ToBytes(parsed.d);
                const plainBytes = this._xorTransform(data, salt);
                const jsonStr = new TextDecoder().decode(plainBytes);
                return JSON.parse(jsonStr);
            }
        } catch (e) {
            return null;
        }
        return null;
    },

    _emptyVault() {
        return { rememberMe: false, lastUsername: '', accounts: {} };
    },

    async loadVault() {
        try {
            const raw = localStorage.getItem(this.STORAGE_KEY);
            if (!raw) return this._emptyVault();
            const data = await this._decryptPayload(raw);
            if (!data || typeof data !== 'object') {
                localStorage.removeItem(this.STORAGE_KEY);
                return this._emptyVault();
            }
            return {
                rememberMe: Boolean(data.rememberMe),
                lastUsername: typeof data.lastUsername === 'string' ? data.lastUsername : '',
                accounts: (data.accounts && typeof data.accounts === 'object') ? data.accounts : {}
            };
        } catch (e) {
            return this._emptyVault();
        }
    },

    async saveVault(vault) {
        try {
            const normalized = {
                rememberMe: Boolean(vault.rememberMe),
                lastUsername: typeof vault.lastUsername === 'string' ? vault.lastUsername : '',
                accounts: (vault.accounts && typeof vault.accounts === 'object') ? vault.accounts : {}
            };

            const keys = Object.keys(normalized.accounts);
            if (keys.length > this.MAX_ACCOUNTS) {
                keys.sort((a, b) => (normalized.accounts[b]?.updatedAt || 0) - (normalized.accounts[a]?.updatedAt || 0));
                const trimmed = {};
                keys.slice(0, this.MAX_ACCOUNTS).forEach((k) => {
                    trimmed[k] = normalized.accounts[k];
                });
                normalized.accounts = trimmed;
            }

            if (!normalized.rememberMe && Object.keys(normalized.accounts).length === 0) {
                localStorage.removeItem(this.STORAGE_KEY);
                return normalized;
            }

            const encrypted = await this._encryptPayload(normalized);
            localStorage.setItem(this.STORAGE_KEY, encrypted);
            return normalized;
        } catch (e) {
            return vault;
        }
    },

    _clearRememberCookies() {
        try {
            document.cookie = 'joblink_remember_username=; Max-Age=0; path=/; SameSite=Lax';
            document.cookie = 'joblink_remember_flag=; Max-Age=0; path=/; SameSite=Lax';
        } catch (e) {}
    },

    async saveAccount(username, password) {
        const cleanUser = (username || '').trim();
        if (!cleanUser || !password) return this._emptyVault();
        const key = cleanUser.toLowerCase();

        const vault = await this.loadVault();
        vault.accounts[key] = {
            username: cleanUser,
            password: String(password),
            updatedAt: Date.now()
        };
        vault.lastUsername = cleanUser;
        vault.rememberMe = true;

        try {
            localStorage.setItem('joblink_saved_username', cleanUser);
            localStorage.setItem('joblink_remember_me', '1');
        } catch (e) {}

        return this.saveVault(vault);
    },

    async forgetAccount(username, disableRemember = true) {
        const cleanUser = (username || '').trim();
        const key = cleanUser.toLowerCase();
        const vault = await this.loadVault();

        if (key && vault.accounts[key]) {
            delete vault.accounts[key];
        }
        if (disableRemember || (key && vault.lastUsername.toLowerCase() === key)) {
            vault.rememberMe = false;
            vault.lastUsername = '';
        }

        try {
            localStorage.removeItem('joblink_saved_username');
            localStorage.removeItem('joblink_remember_me');
        } catch (e) {}
        this._clearRememberCookies();

        return this.saveVault(vault);
    },

    async updatePasswordIfMatched(oldPassword, newPassword) {
        if (!oldPassword || !newPassword) return;
        const vault = await this.loadVault();
        let changed = false;
        Object.keys(vault.accounts).forEach((k) => {
            if (vault.accounts[k] && vault.accounts[k].password === oldPassword) {
                vault.accounts[k].password = String(newPassword);
                vault.accounts[k].updatedAt = Date.now();
                changed = true;
            }
        });
        if (changed) {
            await this.saveVault(vault);
        }
    },

    async clearAll() {
        try {
            localStorage.removeItem(this.STORAGE_KEY);
            localStorage.removeItem('joblink_saved_username');
            localStorage.removeItem('joblink_remember_me');
        } catch (e) {}
        this._clearRememberCookies();
    }
};

const AuthController = {
    _savedVault: null,

    /**
     * Khởi tạo tính năng ẩn/hiện mật khẩu
     */
    initPasswordToggle() {
        const toggleBtn = document.getElementById('toggle-password-btn');
        const pwdInput = document.getElementById('password');
        if (!toggleBtn || !pwdInput) return;

        toggleBtn.addEventListener('click', (e) => {
            e.preventDefault();
            const isPassword = pwdInput.type === 'password';
            pwdInput.type = isPassword ? 'text' : 'password';

            const eyeOpen = toggleBtn.querySelector('.eye-open');
            const eyeClosed = toggleBtn.querySelector('.eye-closed');
            if (eyeOpen && eyeClosed) {
                eyeOpen.style.display = isPassword ? 'none' : 'block';
                eyeClosed.style.display = isPassword ? 'block' : 'none';
            }
            toggleBtn.setAttribute('title', isPassword ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
            toggleBtn.setAttribute('aria-label', isPassword ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
            pwdInput.focus();
        });
    },

    /**
     * Tự động điền tài khoản và mật khẩu đã lưu trên trình duyệt
     */
    async initRememberMePrefill() {
        const usernameInput = document.getElementById('username');
        const passwordInput = document.getElementById('password');
        const rememberCheckbox = document.getElementById('remember_me');
        if (!usernameInput || !passwordInput) return;

        const applyEntryToForm = (entry, forceFillUsername = false) => {
            if (!entry || !entry.username || !entry.password) return false;
            const entryKey = entry.username.toLowerCase();
            if (forceFillUsername || !usernameInput.value.trim()) {
                usernameInput.value = entry.username;
            }
            if (!passwordInput.value || passwordInput.dataset.autofilledFor) {
                passwordInput.value = entry.password;
                passwordInput.dataset.autofilledFor = entryKey;
            }
            if (rememberCheckbox) {
                rememberCheckbox.checked = true;
            }
            return true;
        };

        try {
            const vault = await BrowserCredentialVault.loadVault();
            this._savedVault = vault;

            const currentTypedKey = usernameInput.value.trim().toLowerCase();
            let prefilled = false;

            // 1. Ưu tiên điền tự động tài khoản và mật khẩu đã lưu gần nhất khi bật ghi nhớ
            if (vault.rememberMe) {
                const lookupKey = currentTypedKey || (vault.lastUsername || '').toLowerCase();
                const entry = lookupKey ? vault.accounts[lookupKey] : null;
                if (entry) {
                    prefilled = applyEntryToForm(entry, !currentTypedKey);
                }
            }

            // 2. Dự phòng dữ liệu ghi nhớ cũ (chỉ mới có tên đăng nhập)
            if (!prefilled) {
                const savedUsername = localStorage.getItem('joblink_saved_username');
                const isRemembered = localStorage.getItem('joblink_remember_me');

                if (savedUsername && !usernameInput.value) {
                    usernameInput.value = savedUsername;
                }
                if (rememberCheckbox && (isRemembered === '1' || savedUsername)) {
                    rememberCheckbox.checked = true;
                }

                // Thử lấy mật khẩu từ Credential Management API của trình duyệt nếu có
                if (
                    rememberCheckbox && rememberCheckbox.checked &&
                    !passwordInput.value &&
                    navigator.credentials && navigator.credentials.get &&
                    window.PasswordCredential
                ) {
                    try {
                        const cred = await navigator.credentials.get({
                            password: true,
                            mediation: 'silent'
                        });
                        if (cred && cred.type === 'password' && cred.password) {
                            const credUser = cred.id || '';
                            if (!usernameInput.value || usernameInput.value.trim().toLowerCase() === credUser.toLowerCase()) {
                                if (credUser && !usernameInput.value) usernameInput.value = credUser;
                                passwordInput.value = cred.password;
                                passwordInput.dataset.autofilledFor = (credUser || usernameInput.value).trim().toLowerCase();
                            }
                        }
                    } catch (credGetErr) {}
                }
            }
        } catch (e) {
            // Trường hợp chế độ riêng tư (incognito) chặn bộ nhớ trình duyệt
        }

        // Khi người dùng nhập hoặc đổi sang tên đăng nhập khác đã từng lưu -> tự động điền mật khẩu tương ứng
        const syncPasswordForTypedUsername = () => {
            const typedKey = usernameInput.value.trim().toLowerCase();
            const accounts = this._savedVault ? this._savedVault.accounts : null;
            const matched = (typedKey && accounts) ? accounts[typedKey] : null;

            if (matched && matched.password) {
                if (!passwordInput.value || passwordInput.dataset.autofilledFor) {
                    passwordInput.value = matched.password;
                    passwordInput.dataset.autofilledFor = typedKey;
                }
                if (rememberCheckbox) {
                    rememberCheckbox.checked = true;
                }
            } else if (passwordInput.dataset.autofilledFor && passwordInput.dataset.autofilledFor !== typedKey) {
                passwordInput.value = '';
                delete passwordInput.dataset.autofilledFor;
            }
        };

        usernameInput.addEventListener('input', syncPasswordForTypedUsername);
        usernameInput.addEventListener('change', syncPasswordForTypedUsername);

        // Nếu người dùng tự gõ lại mật khẩu -> không ghi đè mật khẩu đang gõ
        passwordInput.addEventListener('input', () => {
            delete passwordInput.dataset.autofilledFor;
        });

        // Khi tích / bỏ tích "Lưu mật khẩu trên trình duyệt"
        if (rememberCheckbox) {
            rememberCheckbox.addEventListener('change', async () => {
                const typedKey = usernameInput.value.trim().toLowerCase();
                if (rememberCheckbox.checked) {
                    const vault = this._savedVault || await BrowserCredentialVault.loadVault();
                    this._savedVault = vault;
                    if (typedKey && vault.accounts[typedKey]) {
                        applyEntryToForm(vault.accounts[typedKey], false);
                    } else if (!typedKey && vault.lastUsername && vault.accounts[vault.lastUsername.toLowerCase()]) {
                        applyEntryToForm(vault.accounts[vault.lastUsername.toLowerCase()], true);
                    }
                } else {
                    // Bỏ tích -> xóa thông tin đã lưu khỏi trình duyệt để lần sau không tự điền nữa
                    this._savedVault = await BrowserCredentialVault.forgetAccount(usernameInput.value.trim(), true);
                    delete passwordInput.dataset.autofilledFor;
                }
            });
        }
    },

    /**
     * Xử lý Đăng nhập qua AJAX và Lưu mật khẩu vào trình duyệt
     */
    async login(event) {
        if (event) event.preventDefault();
        const form = document.querySelector('form[action*="/auth/login"]');
        if (!form) return;

        const submitBtn = form.querySelector('button[type="submit"]');
        const usernameInput = form.querySelector('input[name="username"]');
        const passwordInput = form.querySelector('input[name="password"]');
        const rememberCheckbox = form.querySelector('input[name="remember_me"]');

        const username = usernameInput ? usernameInput.value.trim() : '';
        const password = passwordInput ? passwordInput.value : '';
        const rememberMe = rememberCheckbox ? rememberCheckbox.checked : false;

        if (!username || !password) {
            Toast.show('Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu!', 'error');
            return;
        }

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerText = 'Đang xác thực...';
        }

        try {
            const formData = new FormData(form);
            if (rememberMe) {
                formData.set('remember_me', '1');
            } else {
                formData.delete('remember_me');
            }

            const res = await fetch(form.action || '/auth/login', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await res.json();

            if (res.ok && data.success) {
                // 1. Lưu / gỡ tài khoản + mật khẩu (đã mã hóa) trên trình duyệt để lần sau tự động điền
                try {
                    if (rememberMe) {
                        this._savedVault = await BrowserCredentialVault.saveAccount(username, password);
                    } else {
                        this._savedVault = await BrowserCredentialVault.forgetAccount(username, true);
                    }
                } catch (storageErr) {}

                // 2. Đồng bộ thêm với Credential Management API của trình duyệt (Chrome, Edge)
                if (rememberMe && window.PasswordCredential && navigator.credentials && navigator.credentials.store) {
                    try {
                        const cred = new PasswordCredential(form);
                        await Promise.race([
                            navigator.credentials.store(cred),
                            new Promise((resolve) => setTimeout(resolve, 350))
                        ]);
                    } catch (credErr) {
                        console.warn('PasswordCredential store notice:', credErr);
                    }
                }

                const redirectUrl = data.redirect || '/';
                let redirectedFromWorkspace = false;

                // Đăng nhập xong phải bắt đầu workspace mới, không phục hồi các tab
                // còn lại từ phiên trước hoặc giữ trang đăng nhập trong tab con.
                try {
                    const parentWorkspace = window.parent && window.parent !== window
                        ? window.parent.MasterWorkspace
                        : null;
                    if (parentWorkspace && typeof parentWorkspace.clearAllWorkspaceTabs === 'function') {
                        parentWorkspace.clearAllWorkspaceTabs();
                        window.parent.isNavigatingAway = true;
                        window.parent.location.href = redirectUrl;
                        redirectedFromWorkspace = true;
                    } else {
                        [
                            'user_workspace_persistent_tabs',
                            'user_workspace_restore_tabs',
                            'admin_workspace_persistent_tabs',
                            'master_restore_tabs'
                        ].forEach((key) => {
                            sessionStorage.removeItem(key);
                            localStorage.removeItem(key);
                        });
                    }
                } catch (workspaceError) {
                    console.warn('Workspace reset notice:', workspaceError);
                }

                if (redirectedFromWorkspace) return;

                Toast.show(data.message || 'Đăng nhập thành công!', 'success');
                setTimeout(() => {
                    window.location.href = redirectUrl;
                }, 400);
            } else {
                Toast.show(data.message || 'Đăng nhập thất bại!', 'error');
                if (submitBtn) {
                    if ((res.status === 429 || data.locked) && data.retry_after > 0) {
                        this.startLoginLockCountdown(submitBtn, parseInt(data.retry_after, 10), data.message);
                    } else {
                        submitBtn.disabled = false;
                        submitBtn.innerText = 'Đăng nhập ngay';
                    }
                }
            }
        } catch (err) {
            // Fallback submit form truyền thống nếu AJAX lỗi
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerText = 'Đang chuyển tiếp...';
            }
            form.submit();
        }
    },

    _loginLockTimer: null,

    /**
     * Hiển thị bộ đếm ngược khóa tạm khi đăng nhập sai mật khẩu quá nhiều lần
     */
    startLoginLockCountdown(submitBtn, seconds, message) {
        if (this._loginLockTimer) {
            clearInterval(this._loginLockTimer);
            this._loginLockTimer = null;
        }
        let remaining = Math.max(1, parseInt(seconds, 10) || 60);
        const form = document.querySelector('form[action*="/auth/login"]');
        let banner = document.getElementById('login-lockout-banner');
        if (!banner && form) {
            banner = document.createElement('div');
            banner.id = 'login-lockout-banner';
            banner.className = 'alert alert-danger';
            banner.style.cssText = 'margin-bottom: 1.15rem; font-size: 0.88rem; border-radius: 8px; padding: 0.75rem 1rem; line-height: 1.45;';
            form.parentNode.insertBefore(banner, form);
        }

        const renderTick = () => {
            const mins = Math.floor(remaining / 60);
            const secs = String(remaining % 60).padStart(2, '0');
            const clock = `${mins}:${secs}`;
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerText = `Tạm khóa (${clock})`;
            }
            if (banner) {
                banner.style.display = 'block';
                banner.textContent = (message || 'Bạn đã nhập sai mật khẩu quá nhiều lần.') + ` Thử lại sau ${clock}.`;
            }
        };

        renderTick();
        this._loginLockTimer = setInterval(() => {
            remaining--;
            if (remaining <= 0) {
                clearInterval(this._loginLockTimer);
                this._loginLockTimer = null;
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerText = 'Đăng nhập ngay';
                }
                if (banner) {
                    banner.style.display = 'none';
                }
            } else {
                renderTick();
            }
        }, 1000);
    },

    _submittingStep1: false,
    _submittingStep2: false,
    _currentRegisterStep: 1,
    _step1Validated: false,
    _registrationCompleted: false,
    _lastSyncedPhone: '',
    _lastSyncedEmail: '',

    /**
     * Chuyển đổi hiển thị Bước trong Wizard đăng ký
     */
    goToStep(stepNumber) {
        this._currentRegisterStep = stepNumber;

        const regWrapper = document.getElementById('register-wizard-wrapper');
        if (regWrapper) {
            regWrapper.classList.toggle('is-step-2', stepNumber === 2);
        }

        // Cập nhật Panels
        document.querySelectorAll('.wizard-step-panel').forEach(p => p.classList.remove('active'));
        const targetPanel = document.getElementById(`wizard-panel-${stepNumber}`);
        if (targetPanel) targetPanel.classList.add('active');

        // Cập nhật Progress fill
        const fillBar = document.getElementById('wizard-progress-fill');
        if (fillBar) {
            if (stepNumber === 1) fillBar.style.width = '0%';
            else if (stepNumber === 2) fillBar.style.width = '50%';
            else if (stepNumber === 3) fillBar.style.width = '100%';
        }

        // Cập nhật Indicators & trạng thái cho phép bấm quay lại / đi tiếp
        for (let i = 1; i <= 3; i++) {
            const ind = document.getElementById(`wizard-indicator-${i}`);
            if (!ind) continue;
            ind.classList.remove('active', 'completed', 'clickable');

            if (i < stepNumber) {
                ind.classList.add('completed');
                ind.querySelector('.wizard-step-circle').innerHTML = '<svg class="icon-svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>';
            } else if (i === stepNumber) {
                ind.classList.add('active');
                ind.querySelector('.wizard-step-circle').innerHTML = i;
            } else {
                ind.querySelector('.wizard-step-circle').innerHTML = i;
            }
        }

        // Cho phép bấm qua lại giữa Bước 1 và Bước 2 khi chưa hoàn tất đăng ký
        const ind1 = document.getElementById('wizard-indicator-1');
        const ind2 = document.getElementById('wizard-indicator-2');
        if (!this._registrationCompleted && stepNumber !== 3) {
            if (stepNumber === 2 && ind1) {
                ind1.classList.add('clickable');
            } else if (stepNumber === 1 && ind2) {
                ind2.classList.add('clickable');
            }
        }

        if (typeof window.fitRegisterCardToViewport === 'function') {
            requestAnimationFrame(() => window.fitRegisterCardToViewport());
        }
    },

    /**
     * Xử lý khi người dùng bấm trực tiếp vào thanh bước (1 <-> 2) để kiểm tra / chỉnh sửa
     */
    handleWizardStepClick(targetStep) {
        if (this._registrationCompleted || this._currentRegisterStep === 3) return;

        if (targetStep === 1 && this._currentRegisterStep === 2) {
            this.goToStep(1);
            return;
        }

        if (targetStep === 2 && this._currentRegisterStep === 1) {
            // Chạy kiểm tra và cập nhật thông tin Bước 1 đã sửa trước khi sang Bước 2
            this.registerStep1();
        }
    },

    /**
     * Xử lý Đăng ký Bước 1 (Kiểm tra hợp lệ/trùng lặp & lưu tạm vào phiên, chưa tạo DB)
     */
    async registerStep1(event) {
        if (event) event.preventDefault();
        if (this._submittingStep1) return;

        const form = document.getElementById('form-register-step-1') || document.querySelector('form[action*="/auth/register"]');
        if (!form) return;

        const username = form.querySelector('input[name="username"]')?.value.trim() || '';
        const email = form.querySelector('input[name="email"]')?.value.trim() || '';
        const password = form.querySelector('input[name="password"]')?.value || '';
        const confirmPassword = form.querySelector('input[name="confirm_password"]')?.value;
        const roleType = form.querySelector('input[name="role_type"]')?.value || 'JOB_SEEKER';

        // Kiểm tra định dạng username theo từng vai trò
        if (roleType === 'JOB_SEEKER') {
            const phoneRegex = /^(0[3|5|7|8|9])[0-9]{8}$/;
            if (!phoneRegex.test(username)) {
                Toast.show('Người lao động phải nhập Tên tài khoản là Số điện thoại Việt Nam hợp lệ (10 chữ số, bắt đầu bằng 03, 05, 07, 08, 09)!', 'error');
                return;
            }
        } else {
            if (/^[0-9]+$/.test(username)) {
                Toast.show('Tên tài khoản Nhà tuyển dụng phải ở dạng chữ (Ví dụ: becamex_idc, vinamilk), không được đặt toàn bộ bằng số!', 'error');
                return;
            }
            const usernameRegex = /^[a-zA-Z0-9_]{3,30}$/;
            if (!usernameRegex.test(username)) {
                Toast.show('Tên tài khoản Nhà tuyển dụng chỉ gồm chữ cái, số và dấu gạch dưới (từ 3 đến 30 ký tự)!', 'error');
                return;
            }
        }

        if (!email || !email.includes('@')) {
            Toast.show('Vui lòng nhập địa chỉ email hợp lệ!', 'error');
            return;
        }

        if (!password || password.length < 6) {
            Toast.show('Mật khẩu tối thiểu phải từ 6 ký tự trở lên!', 'error');
            return;
        }

        if (confirmPassword !== undefined && password !== confirmPassword) {
            Toast.show('Mật khẩu xác nhận không trùng khớp!', 'error');
            return;
        }

        const submitBtn = document.getElementById('btn-submit-step-1') || form.querySelector('button[type="submit"]');
        const origBtnText = submitBtn ? submitBtn.innerHTML : 'Tiếp';
        this._submittingStep1 = true;
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = 'Đang xử lý...';
        }

        try {
            const formData = new FormData(form);
            const res = await fetch(form.action || '/auth/register', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await res.json();

            if (res.ok && data.success) {
                const wasValidated = this._step1Validated;
                this._step1Validated = true;
                Toast.show(data.message || (wasValidated ? 'Đã cập nhật thông tin bước 1!' : 'Thông tin tài khoản hợp lệ! Hãy hoàn thiện hồ sơ ở bước 2.'), 'success');

                // Đồng bộ vai trò, SĐT (NLĐ) hoặc email liên hệ (NTD) sang Bước 2 mà không ghi đè dữ liệu người dùng tự sửa
                if (typeof window.syncStep2RoleFields === 'function') {
                    window.syncStep2RoleFields(roleType);
                }

                if (roleType === 'JOB_SEEKER') {
                    const phoneField = document.getElementById('step2_phone_number');
                    if (phoneField && (!phoneField.value.trim() || phoneField.value.trim() === this._lastSyncedPhone)) {
                        phoneField.value = username;
                    }
                    this._lastSyncedPhone = username;
                } else {
                    const empEmailField = document.getElementById('step2_employer_email');
                    if (empEmailField && (!empEmailField.value.trim() || empEmailField.value.trim() === this._lastSyncedEmail)) {
                        empEmailField.value = email;
                    }
                    this._lastSyncedEmail = email;
                }

                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = 'Tiếp';
                }

                // Chuyển sang Bước 2
                AuthController.goToStep(2);
            } else {
                Toast.show(data.message || 'Thông tin đăng ký chưa hợp lệ!', 'error');
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = origBtnText;
                }
            }
        } catch (err) {
            Toast.show('Lỗi kết nối máy chủ, vui lòng thử lại!', 'error');
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = origBtnText;
            }
        } finally {
            this._submittingStep1 = false;
        }
    },

    /**
     * Xử lý Đăng ký Bước 2 (Bắt buộc nhập hồ sơ, tạo tài khoản + lưu hồ sơ cùng lúc)
     */
    async registerStep2(event) {
        if (event) event.preventDefault();
        if (this._submittingStep2) return;

        const form = document.getElementById('form-register-step-2');
        if (!form) return;

        const roleType = document.getElementById('input_role_type')?.value || 'JOB_SEEKER';

        // Bắt buộc nhập thông tin hồ sơ cơ bản ở Bước 2 (không nhập -> không tạo tài khoản)
        if (roleType === 'JOB_SEEKER') {
            const fullNameInput = document.getElementById('step2_full_name');
            const phoneInput = document.getElementById('step2_phone_number');
            const fullName = fullNameInput?.value.trim() || '';
            const phone = phoneInput?.value.trim() || '';

            if (!fullName) {
                Toast.show('Vui lòng nhập Họ và Tên đầy đủ ở bước 2 để hoàn tất tạo tài khoản!', 'error');
                fullNameInput?.focus();
                return;
            }
            if (!/^(0[3|5|7|8|9])[0-9]{8}$/.test(phone)) {
                Toast.show('Vui lòng nhập Số điện thoại liên hệ hợp lệ (10 chữ số) ở bước 2!', 'error');
                phoneInput?.focus();
                return;
            }
        } else {
            const empNameInput = document.getElementById('step2_employer_name');
            const empName = empNameInput?.value.trim() || '';
            if (!empName) {
                Toast.show('Vui lòng nhập Tên doanh nghiệp / công ty ở bước 2 để hoàn tất tạo tài khoản!', 'error');
                empNameInput?.focus();
                return;
            }
        }

        const submitBtn = document.getElementById('btn-submit-step-2');
        const origBtnText = submitBtn ? submitBtn.innerHTML : 'Tiếp';
        this._submittingStep2 = true;
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = 'Đang xử lý...';
        }

        try {
            if (typeof window.syncRegisterLocationFields === 'function') {
                window.syncRegisterLocationFields();
            }
            const formData = new FormData(form);
            const res = await fetch(form.action || '/auth/register-step2', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await res.json();

            if (res.ok && data.success) {
                this._registrationCompleted = true;
                Toast.show(data.message || 'Đăng ký tài khoản và lưu hồ sơ thành công!', 'success');

                // Chỉ lưu thông tin ghi nhớ trình duyệt khi tài khoản đã được khởi tạo chính thức
                const step1Form = document.getElementById('form-register-step-1');
                const savedUser = step1Form?.querySelector('input[name="username"]')?.value.trim();
                if (step1Form && window.PasswordCredential && navigator.credentials && navigator.credentials.store) {
                    try {
                        const cred = new PasswordCredential(step1Form);
                        await navigator.credentials.store(cred);
                    } catch (credErr) {}
                }
                if (savedUser) {
                    try {
                        localStorage.setItem('joblink_saved_username', savedUser);
                        localStorage.setItem('joblink_remember_me', '1');
                    } catch (e) {}
                }

                // Cập nhật màn hình Bước 3 (Hoàn tất)
                if (data.data) {
                    const d = data.data;
                    const resName = document.getElementById('res-display-name');
                    if (resName) resName.innerText = d.display_name;

                    const resId = document.getElementById('res-account-id');
                    if (resId && d.formatted_id) resId.innerText = d.formatted_id;

                    const btnPrimary = document.getElementById('btn-action-primary');
                    if (btnPrimary && d.ai_url) {
                        btnPrimary.href = d.ai_url;
                        btnPrimary.innerHTML = (d.role === 'JOB_SEEKER')
                            ? '<svg class="icon-svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;margin-right:6px;"><path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"></path></svg>Khám phá việc làm phù hợp gợi ý từ AI'
                            : '<svg class="icon-svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;margin-right:6px;"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>Đăng tin tuyển dụng đầu tiên ngay';
                    }

                    const btnSecondary = document.getElementById('btn-action-secondary');
                    if (btnSecondary && d.dash_url) btnSecondary.href = d.dash_url;
                }

                // Chuyển sang Bước 3
                setTimeout(() => {
                    AuthController.goToStep(3);
                }, 300);
            } else {
                Toast.show(data.message || 'Không thể lưu hồ sơ!', 'error');
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = origBtnText;
                }
                if (data && data.redirect_step === 1) {
                    AuthController.goToStep(1);
                }
            }
        } catch (err) {
            Toast.show('Lỗi kết nối máy chủ, vui lòng thử lại!', 'error');
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = origBtnText;
            }
        } finally {
            this._submittingStep2 = false;
        }
    },


    /**
     * Bật/tắt ẩn hiện mật khẩu cho một input cụ thể
     */
    toggleInputVisibility(inputId, btn) {
        const input = document.getElementById(inputId);
        if (!input) return;
        const isPassword = input.type === 'password';
        input.type = isPassword ? 'text' : 'password';

        const eyeOpen = btn.querySelector('.eye-open');
        const eyeClosed = btn.querySelector('.eye-closed');
        if (eyeOpen && eyeClosed) {
            eyeOpen.style.display = isPassword ? 'none' : 'block';
            eyeClosed.style.display = isPassword ? 'block' : 'none';
        }
        btn.setAttribute('title', isPassword ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
        btn.setAttribute('aria-label', isPassword ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
        input.focus();
    },

    /**
     * Chuyển đổi giữa các bước trong Wizard quên mật khẩu
     */
    forgotGoToStep(stepNumber) {
        // Cập nhật các panels
        document.querySelectorAll('.forgot-panel').forEach(p => p.classList.remove('active'));
        const target = document.getElementById(`forgot-panel-${stepNumber}`);
        if (target) target.classList.add('active');

        // Cập nhật thanh tiến trình Fill bar
        const fillBar = document.getElementById('forgot-progress-fill');
        if (fillBar) {
            if (stepNumber === 1) fillBar.style.width = '0%';
            else if (stepNumber === 2) fillBar.style.width = '50%';
            else if (stepNumber === 3) fillBar.style.width = '100%';
        }

        // Cập nhật các Node chỉ báo
        for (let i = 1; i <= 3; i++) {
            const node = document.getElementById(`wizard-node-${i}`);
            if (!node) continue;
            node.classList.remove('active', 'completed');
            if (i < stepNumber) {
                node.classList.add('completed');
                node.querySelector('.node-circle').innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>';
            } else if (i === stepNumber) {
                node.classList.add('active');
                node.querySelector('.node-circle').innerText = i;
            } else {
                node.querySelector('.node-circle').innerText = i;
            }
        }

        document.querySelector('.forgot-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    },

    /**
     * Quên mật khẩu - Bước 1: Kiểm tra tài khoản theo Số điện thoại hoặc Email
     */
    async forgotStep1(event) {
        if (event) event.preventDefault();
        const form = document.getElementById('form-forgot-step-1');
        if (!form) return;

        const identityInput = form.querySelector('input[name="identity"]');
        const identity = identityInput?.value.trim();
        if (!identity) {
            Toast.show('Vui lòng nhập Số điện thoại hoặc Email đăng ký!', 'error');
            return;
        }

        const submitBtn = document.getElementById('btn-submit-step-1') || form.querySelector('button[type="submit"]');
        const origBtnText = submitBtn ? submitBtn.innerHTML : '';
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '⏳ Đang kiểm tra...';
        }

        try {
            const formData = new FormData(form);
            formData.set('step', '1');

            const res = await fetch(form.action || '/auth/forgot-password', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await res.json();

            if (res.ok && data.success) {
                Toast.show(data.message || 'Đã tìm thấy tài khoản!', 'success');

                // Cập nhật thông tin thẻ tài khoản ở Bước 2
                if (data.data) {
                    const d = data.data;
                    const nameEl = document.getElementById('verify-account-name');
                    if (nameEl) nameEl.innerText = d.display_name || 'Người dùng JobLink';

                    const phoneEl = document.getElementById('verify-account-phone');
                    if (phoneEl) {
                        const roleName = (d.role === 'EMPLOYER_ADMIN') ? 'Nhà tuyển dụng' : 'Người lao động';
                        phoneEl.innerText = `${d.masked_phone || ''} (${roleName})`;
                    }

                    // Hiển thị form câu hỏi tương ứng với vai trò
                    const seekerFields = document.getElementById('fields-seeker-verify');
                    const employerFields = document.getElementById('fields-employer-verify');

                    if (d.role === 'EMPLOYER_ADMIN') {
                        if (seekerFields) seekerFields.style.display = 'none';
                        if (employerFields) employerFields.style.display = 'block';
                    } else {
                        if (seekerFields) seekerFields.style.display = 'block';
                        if (employerFields) employerFields.style.display = 'none';
                    }
                }

                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = origBtnText;
                }

                // Chuyển sang Bước 2
                AuthController.forgotGoToStep(2);
            } else {
                Toast.show(data.message || 'Không tìm thấy tài khoản khớp với thông tin đã nhập!', 'error');
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = origBtnText;
                }
            }
        } catch (err) {
            Toast.show('Lỗi kết nối máy chủ, vui lòng thử lại!', 'error');
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = origBtnText;
            }
        }
    },

    /**
     * Quên mật khẩu - Bước 2: Xác thực câu hỏi bảo mật (Ngày sinh, CCCD, GPKD...)
     */
    async forgotStep2(event) {
        if (event) event.preventDefault();
        const form = document.getElementById('form-forgot-step-2');
        if (!form) return;

        const submitBtn = document.getElementById('btn-submit-step-2') || form.querySelector('button[type="submit"]');
        const origBtnText = submitBtn ? submitBtn.innerHTML : '';
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '⏳ Đang xác thực...';
        }

        try {
            const formData = new FormData(form);
            formData.set('step', '2');

            const res = await fetch(form.action || '/auth/forgot-password', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await res.json();

            if (res.ok && data.success) {
                Toast.show(data.message || 'Xác thực thông tin thành công!', 'success');

                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = origBtnText;
                }

                // Chuyển sang Bước 3
                AuthController.forgotGoToStep(3);
            } else {
                Toast.show(data.message || 'Thông tin xác thực không trùng khớp với hồ sơ!', 'error');
                if (data.redirect_step === 1) {
                    setTimeout(() => AuthController.forgotGoToStep(1), 1500);
                }
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = origBtnText;
                }
            }
        } catch (err) {
            Toast.show('Lỗi kết nối máy chủ, vui lòng thử lại!', 'error');
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = origBtnText;
            }
        }
    },

    /**
     * Quên mật khẩu - Bước 3: Đặt mật khẩu mới
     */
    async forgotStep3(event) {
        if (event) event.preventDefault();
        const form = document.getElementById('form-forgot-step-3');
        if (!form) return;

        const newPass = form.querySelector('input[name="new_password"]')?.value;
        const confirmPass = form.querySelector('input[name="confirm_password"]')?.value;

        if (!newPass || !confirmPass) {
            Toast.show('Vui lòng nhập đầy đủ mật khẩu mới và xác nhận mật khẩu!', 'error');
            return;
        }

        if (newPass.length < 6) {
            Toast.show('Mật khẩu mới phải có tối thiểu 6 ký tự!', 'error');
            return;
        }

        if (newPass !== confirmPass) {
            Toast.show('Mật khẩu xác nhận không trùng khớp!', 'error');
            return;
        }

        const submitBtn = document.getElementById('btn-submit-step-3') || form.querySelector('button[type="submit"]');
        const origBtnText = submitBtn ? submitBtn.innerHTML : '';
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '⏳ Đang lưu mật khẩu...';
        }

        try {
            const formData = new FormData(form);
            formData.set('step', '3');

            const res = await fetch(form.action || '/auth/forgot-password', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await res.json();

            if (res.ok && data.success) {
                try {
                    await BrowserCredentialVault.clearAll();
                } catch (e) {}
                Toast.show(data.message || 'Đặt lại mật khẩu thành công!', 'success');
                setTimeout(() => {
                    window.location.href = data.redirect || '/auth/login';
                }, 1000);
            } else {
                Toast.show(data.message || 'Không thể đặt lại mật khẩu!', 'error');
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = origBtnText;
                }
            }
        } catch (err) {
            Toast.show('Lỗi kết nối máy chủ, vui lòng thử lại!', 'error');
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = origBtnText;
            }
        }
    },

    /**
     * Xử lý Đổi mật khẩu qua AJAX
     */
    async changePassword(event) {
        if (event) event.preventDefault();
        const form = document.querySelector('#form-change-password') || document.querySelector('form[action*="/auth/change-password"]');
        if (!form) return;

        const newPass = form.querySelector('input[name="new_password"]')?.value;
        const confirmPass = form.querySelector('input[name="confirm_password"]')?.value;

        if (newPass !== confirmPass) {
            Toast.show('Mật khẩu xác nhận không khớp!', 'error');
            return;
        }

        if (newPass.length < 6) {
            Toast.show('Mật khẩu mới phải có tối thiểu 6 ký tự!', 'error');
            return;
        }

        const submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerText = 'Đang cập nhật...';
        }

        try {
            const formData = new FormData(form);
            const res = await fetch(form.action || '/auth/change-password', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await res.json();

            if (res.ok && data.success) {
                try {
                    const oldPass = form.querySelector('input[name="old_password"], input[name="current_password"]')?.value || '';
                    if (oldPass && newPass) {
                        await BrowserCredentialVault.updatePasswordIfMatched(oldPass, newPass);
                    }
                } catch (e) {}
                Toast.show(data.message || 'Đổi mật khẩu thành công!', 'success');
                form.reset();
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerText = 'Cập nhật mật khẩu';
                }
            } else {
                Toast.show(data.message || 'Đổi mật khẩu không thành công!', 'error');
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerText = 'Cập nhật mật khẩu';
                }
            }
        } catch (err) {
            form.submit();
        }
    },

    /**
     * Khởi tạo lắng nghe sự kiện
     */
    init() {
        // Khởi tạo các tiện ích đăng nhập và lưu mật khẩu
        this.initPasswordToggle();
        this.initRememberMePrefill();

        const loginForm = document.querySelector('form[action*="/auth/login"]');
        if (loginForm) {
            loginForm.addEventListener('submit', (e) => this.login(e));
        }

        const regWrapper = document.getElementById('register-wizard-wrapper');
        if (regWrapper) {
            const initStep = parseInt(regWrapper.getAttribute('data-initial-step') || '1', 10);
            this._currentRegisterStep = initStep;
            if (initStep === 2) this._step1Validated = true;
            if (initStep === 3) this._registrationCompleted = true;

            const initUserVal = document.getElementById('input_username')?.value.trim() || '';
            if (initUserVal && (document.getElementById('input_role_type')?.value || 'JOB_SEEKER') === 'JOB_SEEKER') {
                this._lastSyncedPhone = initUserVal;
            }

            // Hỗ trợ phím Enter/Space khi chọn bước trên thanh tiến trình
            ['wizard-indicator-1', 'wizard-indicator-2'].forEach((id, idx) => {
                const el = document.getElementById(id);
                if (el) {
                    el.addEventListener('keydown', (e) => {
                        if (e.key === 'Enter' || e.key === ' ') {
                            e.preventDefault();
                            this.handleWizardStepClick(idx + 1);
                        }
                    });
                }
            });

            // Nếu rời trang / đóng tab khi chưa lưu Bước 2 -> xóa bản nháp trong phiên (không giữ tài khoản)
            const cancelUrl = regWrapper.getAttribute('data-cancel-url');
            if (cancelUrl) {
                window.addEventListener('pagehide', () => {
                    if (this._step1Validated && !this._registrationCompleted && navigator.sendBeacon) {
                        navigator.sendBeacon(cancelUrl);
                    }
                });
            }
        }

        const step1Form = document.getElementById('form-register-step-1') || document.querySelector('form[action*="/auth/register"]');
        if (step1Form) {
            step1Form.addEventListener('submit', (e) => this.registerStep1(e));
        }

        const step2Form = document.getElementById('form-register-step-2') || document.querySelector('form[action*="/auth/register-step2"]');
        if (step2Form) {
            step2Form.addEventListener('submit', (e) => this.registerStep2(e));
        }

        const backStep1Btn = document.getElementById('btn-back-step-1');
        if (backStep1Btn) {
            backStep1Btn.addEventListener('click', () => this.goToStep(1));
        }

        const forgotStep1 = document.getElementById('form-forgot-step-1');
        if (forgotStep1) {
            forgotStep1.addEventListener('submit', (e) => this.forgotStep1(e));
        }

        const forgotStep2 = document.getElementById('form-forgot-step-2');
        if (forgotStep2) {
            forgotStep2.addEventListener('submit', (e) => this.forgotStep2(e));
        }

        const forgotStep3 = document.getElementById('form-forgot-step-3');
        if (forgotStep3) {
            forgotStep3.addEventListener('submit', (e) => this.forgotStep3(e));
        }

        const forgotOldForm = document.querySelector('#form-forgot-password');
        if (forgotOldForm) {
            forgotOldForm.addEventListener('submit', (e) => this.forgotStep3(e));
        }

        const changePwdForm = document.querySelector('#form-change-password') || document.querySelector('form[action*="/auth/change-password"]');
        if (changePwdForm) {
            changePwdForm.addEventListener('submit', (e) => this.changePassword(e));
        }
    }
};

window.AuthController = AuthController;
document.addEventListener('DOMContentLoaded', () => AuthController.init());


