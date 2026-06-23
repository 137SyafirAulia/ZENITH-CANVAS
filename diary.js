// Diary-specific JavaScript

class DiaryManager {
    constructor() {
        this.init();
    }

    init() {
        this.setupEntryActions();
        this.setupRealTimeAnalysis();
        this.setupEntryFilters();
        this.setupSearch();
    }

    setupEntryActions() {
        // Delete confirmation
        document.querySelectorAll('.delete-entry').forEach(button => {
            button.addEventListener('click', (e) => {
                e.preventDefault();
                const entryId = button.getAttribute('data-entry-id');
                const entryTitle = button.getAttribute('data-entry-title');
                
                if (confirm(`Are you sure you want to delete "${entryTitle}"? This action cannot be undone.`)) {
                    this.deleteEntry(entryId);
                }
            });
        });

        // Toggle private status (if applicable)
        document.querySelectorAll('.toggle-private').forEach(button => {
            button.addEventListener('click', async (e) => {
                e.preventDefault();
                const entryId = button.getAttribute('data-entry-id');
                await this.togglePrivateStatus(entryId);
            });
        });
    }

    async deleteEntry(entryId) {
        try {
            const response = await fetch(`process_entry.php?action=delete&id=${entryId}`, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            
            const result = await response.json();
            
            if (result.success) {
                this.showToast('Entry deleted successfully', 'success');
                // Remove entry from DOM
                const entryElement = document.querySelector(`[data-entry-id="${entryId}"]`);
                if (entryElement) {
                    entryElement.closest('.entry-card, .entry-grid-card').style.opacity = '0';
                    setTimeout(() => {
                        entryElement.closest('.entry-card, .entry-grid-card').remove();
                    }, 300);
                }
            } else {
                this.showToast(result.message || 'Failed to delete entry', 'error');
            }
        } catch (error) {
            console.error('Delete error:', error);
            this.showToast('An error occurred while deleting the entry', 'error');
        }
    }

    async togglePrivateStatus(entryId) {
        try {
            const response = await fetch(`process_entry.php?action=toggle_private&id=${entryId}`, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            
            const result = await response.json();
            
            if (result.success) {
                this.showToast(`Entry marked as ${result.is_private ? 'private' : 'public'}`, 'success');
                // Update button text
                const button = document.querySelector(`.toggle-private[data-entry-id="${entryId}"]`);
                if (button) {
                    button.innerHTML = result.is_private ? 
                        '<i class="fas fa-lock"></i> Private' : 
                        '<i class="fas fa-globe"></i> Public';
                }
            } else {
                this.showToast(result.message || 'Failed to update privacy status', 'error');
            }
        } catch (error) {
            console.error('Toggle privacy error:', error);
            this.showToast('An error occurred while updating privacy status', 'error');
        }
    }

    setupRealTimeAnalysis() {
        const contentTextarea = document.getElementById('entryContent');
        if (!contentTextarea) return;

        let analysisTimeout;
        
        contentTextarea.addEventListener('input', () => {
            clearTimeout(analysisTimeout);
            
            // Only analyze if there's enough text
            if (contentTextarea.value.trim().length < 10) return;
            
            analysisTimeout = setTimeout(() => {
                this.analyzeContent(contentTextarea.value);
            }, 1000);
        });
    }

    async analyzeContent(content) {
        try {
            const response = await fetch('process_entry.php?action=analyze', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'text=' + encodeURIComponent(content)
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.updateAnalysisDisplay(data);
                
                // Auto-suggest color based on sentiment
                this.suggestColor(data.sentiment_score);
                
                // Update mood field if exists and empty
                const moodField = document.getElementById('entryMood');
                if (moodField && !moodField.value.trim()) {
                    moodField.value = data.mood;
                }
            }
        } catch (error) {
            console.error('Analysis error:', error);
        }
    }

    updateAnalysisDisplay(analysis) {
        let analysisContainer = document.getElementById('analysisResults');
        
        if (!analysisContainer) {
            analysisContainer = document.createElement('div');
            analysisContainer.id = 'analysisResults';
            analysisContainer.className = 'analysis-results';
            
            const contentField = document.getElementById('entryContent');
            if (contentField && contentField.parentNode) {
                contentField.parentNode.insertBefore(analysisContainer, contentField.nextSibling);
            }
        }
        
        // Determine sentiment color
        let sentimentColor = '#10b981'; // Default green
        if (analysis.sentiment_score < 0.4) sentimentColor = '#ef4444'; // Red
        else if (analysis.sentiment_score < 0.6) sentimentColor = '#f59e0b'; // Amber
        
        analysisContainer.innerHTML = `
            <div class="analysis-card">
                <h4><i class="fas fa-brain"></i> Real-time Analysis</h4>
                <div class="analysis-grid">
                    <div class="analysis-item">
                        <span class="analysis-label">Sentiment</span>
                        <div class="sentiment-bar">
                            <div class="sentiment-fill" style="width: ${analysis.sentiment_score * 100}%; background: ${sentimentColor}"></div>
                        </div>
                        <span class="analysis-value">${(analysis.sentiment_score * 100).toFixed(1)}%</span>
                    </div>
                    <div class="analysis-item">
                        <span class="analysis-label">Mood</span>
                        <span class="analysis-value mood-badge" style="background: ${sentimentColor}20; color: ${sentimentColor}">
                            ${analysis.mood}
                        </span>
                    </div>
                    <div class="analysis-item">
                        <span class="analysis-label">Words</span>
                        <span class="analysis-value">${analysis.word_count}</span>
                    </div>
                    <div class="analysis-item">
                        <span class="analysis-label">Reading Time</span>
                        <span class="analysis-value">${analysis.reading_time_minutes} min</span>
                    </div>
                </div>
                ${analysis.keywords && analysis.keywords.length > 0 ? `
                    <div class="keywords">
                        <span class="analysis-label">Keywords:</span>
                        ${analysis.keywords.map(keyword => 
                            `<span class="keyword">${keyword}</span>`
                        ).join('')}
                    </div>
                ` : ''}
            </div>
        `;
        
        // Add styles if not already present
        if (!document.getElementById('analysis-styles')) {
            const styles = document.createElement('style');
            styles.id = 'analysis-styles';
            styles.textContent = `
                .analysis-results {
                    margin: 1.5rem 0;
                }
                
                .analysis-card {
                    background: rgba(255, 255, 255, 0.05);
                    border-radius: 12px;
                    padding: 1.5rem;
                    border: 1px solid rgba(255, 255, 255, 0.1);
                }
                
                .analysis-card h4 {
                    margin-bottom: 1rem;
                    color: #f8fafc;
                    display: flex;
                    align-items: center;
                    gap: 0.5rem;
                    font-size: 1.1rem;
                }
                
                .analysis-grid {
                    display: grid;
                    grid-template-columns: repeat(2, 1fr);
                    gap: 1rem;
                    margin-bottom: 1rem;
                }
                
                .analysis-item {
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                }
                
                .analysis-label {
                    color: #cbd5e1;
                    font-size: 0.9rem;
                }
                
                .analysis-value {
                    color: #f8fafc;
                    font-weight: 600;
                    font-size: 0.9rem;
                }
                
                .sentiment-bar {
                    flex: 1;
                    height: 8px;
                    background: rgba(255, 255, 255, 0.1);
                    border-radius: 4px;
                    margin: 0 1rem;
                    overflow: hidden;
                }
                
                .sentiment-fill {
                    height: 100%;
                    border-radius: 4px;
                }
                
                .mood-badge {
                    padding: 0.25rem 0.75rem;
                    border-radius: 20px;
                    font-size: 0.8rem;
                }
                
                .keywords {
                    display: flex;
                    flex-wrap: wrap;
                    gap: 0.5rem;
                    margin-top: 1rem;
                    padding-top: 1rem;
                    border-top: 1px solid rgba(255, 255, 255, 0.1);
                }
                
                .keyword {
                    background: rgba(79, 70, 229, 0.2);
                    color: #a5b4fc;
                    padding: 0.25rem 0.75rem;
                    border-radius: 20px;
                    font-size: 0.8rem;
                }
            `;
            document.head.appendChild(styles);
        }
    }

    suggestColor(sentimentScore) {
        const colorPicker = document.querySelector('.color-picker');
        if (!colorPicker) return;
        
        // Map sentiment to color
        let suggestedColor;
        if (sentimentScore >= 0.7) suggestedColor = '#10b981';
        else if (sentimentScore >= 0.6) suggestedColor = '#14b8a6';
        else if (sentimentScore >= 0.5) suggestedColor = '#3b82f6';
        else if (sentimentScore >= 0.4) suggestedColor = '#4f46e5';
        else if (sentimentScore >= 0.3) suggestedColor = '#f59e0b';
        else suggestedColor = '#ef4444';
        
        // Find and highlight suggested color
        const colorOptions = colorPicker.querySelectorAll('.color-option');
        colorOptions.forEach(option => {
            option.classList.remove('suggested');
            if (option.getAttribute('data-color') === suggestedColor) {
                option.classList.add('suggested');
                option.title = 'Suggested based on sentiment';
                
                // Add pulsing animation
                option.style.animation = 'pulse 2s infinite';
            } else {
                option.style.animation = '';
            }
        });
        
        // Add pulse animation if not already present
        if (!document.getElementById('pulse-animation')) {
            const style = document.createElement('style');
            style.id = 'pulse-animation';
            style.textContent = `
                @keyframes pulse {
                    0% { transform: scale(1); }
                    50% { transform: scale(1.1); }
                    100% { transform: scale(1); }
                }
                
                .color-option.suggested {
                    box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.5);
                }
            `;
            document.head.appendChild(style);
        }
    }

    setupEntryFilters() {
        const filterForm = document.getElementById('filterForm');
        if (!filterForm) return;
        
        // Auto-submit on change
        filterForm.querySelectorAll('select, input').forEach(element => {
            element.addEventListener('change', () => {
                filterForm.submit();
            });
        });
        
        // Date range inputs
        const startDate = document.getElementById('start_date');
        const endDate = document.getElementById('end_date');
        
        if (startDate && endDate) {
            // Set max date for start date
            startDate.max = endDate.value || new Date().toISOString().split('T')[0];
            // Set min date for end date
            endDate.min = startDate.value || '2000-01-01';
            
            startDate.addEventListener('change', () => {
                endDate.min = startDate.value;
            });
            
            endDate.addEventListener('change', () => {
                startDate.max = endDate.value;
            });
        }
    }

    setupSearch() {
        const searchForm = document.querySelector('.search-form');
        if (!searchForm) return;
        
        // Auto-submit for radio buttons
        searchForm.querySelectorAll('input[type="radio"]').forEach(radio => {
            radio.addEventListener('change', () => {
                searchForm.submit();
            });
        });
        
        // Color picker for search
        document.querySelectorAll('.color-option-sm').forEach(option => {
            option.addEventListener('click', function() {
                const color = this.getAttribute('data-color');
                document.querySelector('input[name="q"]').value = color;
                document.querySelector('input[name="type"][value="color"]').checked = true;
                searchForm.submit();
            });
        });
        
        // Highlight search results
        const urlParams = new URLSearchParams(window.location.search);
        const searchTerm = urlParams.get('q');
        const searchType = urlParams.get('type') || 'all';
        
        if (searchTerm && (searchType === 'all' || searchType === 'title')) {
            document.querySelectorAll('.result-card h3').forEach(title => {
                const html = title.innerHTML;
                const highlighted = html.replace(
                    new RegExp(`(${searchTerm})`, 'gi'),
                    '<mark>$1</mark>'
                );
                title.innerHTML = highlighted;
            });
        }
    }

    showToast(message, type = 'info') {
        // Use the main ZenithCanvas instance if available
        if (window.zenithCanvas && window.zenithCanvas.showToast) {
            window.zenithCanvas.showToast(message, type);
        } else {
            // Fallback toast implementation
            const toast = document.createElement('div');
            toast.className = `toast toast-${type}`;
            toast.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
                <span>${message}</span>
            `;
            
            toast.style.position = 'fixed';
            toast.style.bottom = '1rem';
            toast.style.left = '50%';
            toast.style.transform = 'translateX(-50%)';
            toast.style.padding = '1rem 1.5rem';
            toast.style.borderRadius = '8px';
            toast.style.background = type === 'success' ? '#10b981' : 
                                   type === 'error' ? '#ef4444' : '#3b82f6';
            toast.style.color = 'white';
            toast.style.display = 'flex';
            toast.style.alignItems = 'center';
            toast.style.gap = '0.75rem';
            toast.style.zIndex = '10000';
            toast.style.boxShadow = '0 4px 6px rgba(0, 0, 0, 0.1)';
            toast.style.animation = 'slideUp 0.3s ease';
            
            document.body.appendChild(toast);
            
            // Auto-remove after 3 seconds
            setTimeout(() => {
                toast.style.opacity = '0';
                setTimeout(() => {
                    toast.remove();
                }, 300);
            }, 3000);
        }
    }
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.diaryManager = new DiaryManager();
    
    // Additional initialization for specific pages
    if (document.getElementById('entryContent')) {
        setupWordCounter();
        setupAutoSave();
    }
    
    if (document.querySelector('.entries-grid')) {
        setupEntrySearch();
        setupLazyLoading();
    }
});

function setupWordCounter() {
    const contentField = document.getElementById('entryContent');
    if (!contentField) return;
    
    const counter = document.createElement('div');
    counter.className = 'word-counter';
    counter.style.color = '#94a3b8';
    counter.style.fontSize = '0.9rem';
    counter.style.textAlign = 'right';
    counter.style.marginTop = '0.5rem';
    
    contentField.parentNode.appendChild(counter);
    
    const updateCounter = () => {
        const text = contentField.value;
        const words = text.trim() ? text.trim().split(/\s+/).length : 0;
        const characters = text.length;
        
        counter.innerHTML = `
            <span>${words} words</span>
            <span> • </span>
            <span>${characters} characters</span>
        `;
        
        // Warning for very long entries
        if (characters > 10000) {
            counter.style.color = '#f59e0b';
        } else {
            counter.style.color = '#94a3b8';
        }
    };
    
    contentField.addEventListener('input', updateCounter);
    updateCounter();
}

function setupAutoSave() {
    const contentField = document.getElementById('entryContent');
    const titleField = document.getElementById('entryTitle');
    
    if (!contentField || !titleField) return;
    
    let saveTimeout;
    const SAVE_INTERVAL = 30000; // 30 seconds
    
    const autoSave = () => {
        const title = titleField.value.trim();
        const content = contentField.value.trim();
        
        if (!title && !content) return;
        
        // Save to localStorage
        const draft = {
            title,
            content,
            timestamp: new Date().toISOString()
        };
        
        localStorage.setItem('zenith_draft', JSON.stringify(draft));
        
        // Show brief notification
        const notification = document.createElement('div');
        notification.textContent = 'Draft auto-saved';
        notification.style.position = 'fixed';
        notification.style.bottom = '1rem';
        notification.style.right = '1rem';
        notification.style.background = '#10b981';
        notification.style.color = 'white';
        notification.style.padding = '0.5rem 1rem';
        notification.style.borderRadius = '6px';
        notification.style.fontSize = '0.9rem';
        notification.style.opacity = '0';
        notification.style.transition = 'opacity 0.3s ease';
        
        document.body.appendChild(notification);
        
        // Fade in and out
        setTimeout(() => notification.style.opacity = '1', 10);
        setTimeout(() => notification.style.opacity = '0', 2000);
        setTimeout(() => notification.remove(), 2300);
    };
    
    // Auto-save on input (debounced)
    const debouncedAutoSave = ZenithCanvasUtils.debounce(autoSave, 1000);
    
    contentField.addEventListener('input', debouncedAutoSave);
    titleField.addEventListener('input', debouncedAutoSave);
    
    // Periodic auto-save
    setInterval(autoSave, SAVE_INTERVAL);
    
    // Load draft on page load
    window.addEventListener('load', () => {
        const draft = localStorage.getItem('zenith_draft');
        if (draft) {
            try {
                const { title, content, timestamp } = JSON.parse(draft);
                if (!titleField.value && title) titleField.value = title;
                if (!contentField.value && content) contentField.value = content;
                
                // Ask user if they want to restore
                if (title || content) {
                    if (confirm('You have a saved draft. Would you like to restore it?')) {
                        if (title) titleField.value = title;
                        if (content) contentField.value = content;
                    }
                }
            } catch (e) {
                console.error('Failed to parse draft:', e);
            }
        }
    });
    
    // Clear draft on form submit
    const form = document.querySelector('form');
    if (form) {
        form.addEventListener('submit', () => {
            localStorage.removeItem('zenith_draft');
        });
    }
}

function setupEntrySearch() {
    const searchInput = document.createElement('input');
    searchInput.type = 'search';
    searchInput.placeholder = 'Search entries...';
    searchInput.className = 'form-control';
    searchInput.style.marginBottom = '1.5rem';
    
    const entriesContainer = document.querySelector('.entries-grid');
    if (!entriesContainer) return;
    
    entriesContainer.parentNode.insertBefore(searchInput, entriesContainer);
    
    let searchTimeout;
    
    searchInput.addEventListener('input', () => {
        clearTimeout(searchTimeout);
        
        searchTimeout = setTimeout(() => {
            const searchTerm = searchInput.value.trim().toLowerCase();
            
            if (searchTerm.length >= 2) {
                filterEntries(searchTerm);
            } else if (searchTerm.length === 0) {
                resetEntryFilter();
            }
        }, 300);
    });
}

function filterEntries(searchTerm) {
    const entries = document.querySelectorAll('.entry-grid-card');
    
    entries.forEach(entry => {
        const title = entry.querySelector('h3')?.textContent.toLowerCase() || '';
        const content = entry.querySelector('.entry-grid-content')?.textContent.toLowerCase() || '';
        const date = entry.querySelector('.entry-date')?.textContent.toLowerCase() || '';
        const mood = entry.querySelector('.mood-badge')?.textContent.toLowerCase() || '';
        
        if (title.includes(searchTerm) || 
            content.includes(searchTerm) || 
            date.includes(searchTerm) || 
            mood.includes(searchTerm)) {
            entry.style.display = 'block';
            entry.classList.add('search-match');
        } else {
            entry.style.display = 'none';
            entry.classList.remove('search-match');
        }
    });
}

function resetEntryFilter() {
    document.querySelectorAll('.entry-grid-card').forEach(entry => {
        entry.style.display = 'block';
        entry.classList.remove('search-match');
    });
}

function setupLazyLoading() {
    // Lazy load images if any
    const images = document.querySelectorAll('img[data-src]');
    
    const imageObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const img = entry.target;
                img.src = img.getAttribute('data-src');
                img.removeAttribute('data-src');
                imageObserver.unobserve(img);
            }
        });
    });
    
    images.forEach(img => imageObserver.observe(img));
}