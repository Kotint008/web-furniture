<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Furniture Search</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 40px 20px;
        }
        
        .search-container {
            width: 100%;
            max-width: 600px;
            position: relative;
            margin-bottom: 30px;
        }
        
        h1 {
            color: #2d3436;
            margin-bottom: 30px;
            text-align: center;
            font-weight: 600;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.1);
        }
        
        .search-box {
            width: 100%;
            padding: 16px 60px 16px 20px;
            font-size: 18px;
            border: none;
            border-radius: 50px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            outline: none;
        }
        
        .search-box:focus {
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
            transform: translateY(-2px);
        }
        
        .search-icon {
            position: absolute;
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
            color: #636e72;
            font-size: 22px;
            cursor: pointer;
        }
        
        .suggestions-container {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border-radius: 15px;
            margin-top: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            z-index: 1000;
            display: none;
            max-height: 300px;
            overflow-y: auto;
        }
        
        .suggestion-item {
            padding: 15px 20px;
            cursor: pointer;
            display: flex;
            align-items: center;
            border-bottom: 1px solid #f1f2f6;
            transition: background 0.2s ease;
        }
        
        .suggestion-item:last-child {
            border-bottom: none;
        }
        
        .suggestion-item:hover, .suggestion-item.selected {
            background: #f8f9fa;
        }
        
        .suggestion-icon {
            margin-right: 15px;
            color: #6c5ce7;
            font-size: 18px;
        }
        
        .suggestion-text {
            font-size: 16px;
            color: #2d3436;
        }
        
        .no-results {
            padding: 15px 20px;
            color: #636e72;
            text-align: center;
            font-style: italic;
        }
        
        .search-history {
            width: 100%;
            max-width: 600px;
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .search-history h2 {
            color: #2d3436;
            margin-bottom: 15px;
            font-size: 20px;
            display: flex;
            align-items: center;
        }
        
        .history-icon {
            margin-right: 10px;
            color: #6c5ce7;
        }
        
        .history-item {
            display: inline-block;
            background: #f8f9fa;
            padding: 8px 15px;
            border-radius: 20px;
            margin: 0 10px 10px 0;
            cursor: pointer;
            transition: all 0.2s ease;
            font-size: 14px;
        }
        
        .history-item:hover {
            background: #6c5ce7;
            color: white;
        }
        
        @media (max-width: 768px) {
            .search-box {
                padding: 14px 50px 14px 18px;
                font-size: 16px;
            }
            
            .search-icon {
                right: 15px;
                font-size: 20px;
            }
        }
    </style>
</head>
<body>
    <h1>Find Your Perfect Furniture</h1>
    
    <div class="search-container">
        <input type="text" class="search-box" id="searchInput" placeholder="Search for furniture or categories...">
        <div class="search-icon">
            <i class="fas fa-search"></i>
        </div>
        <div class="suggestions-container" id="suggestionsContainer"></div>
    </div>
    
    <div class="search-history">
        <h2><i class="fas fa-history history-icon"></i> Recent Searches</h2>
        <div id="historyContainer"></div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('searchInput');
            const suggestionsContainer = document.getElementById('suggestionsContainer');
            const historyContainer = document.getElementById('historyContainer');
            let selectedIndex = -1;
            let currentSuggestions = [];
            
            // Load search history from localStorage
            let searchHistory = JSON.parse(localStorage.getItem('furnitureSearchHistory')) || [];
            renderSearchHistory();
            
            // Event listener for input
            searchInput.addEventListener('input', debounce(function(e) {
                const query = e.target.value.trim();
                
                if (query.length < 2) {
                    suggestionsContainer.style.display = 'none';
                    return;
                }
                
                fetchSuggestions(query);
            }, 300));
            
            // Keyboard navigation
            searchInput.addEventListener('keydown', function(e) {
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    if (selectedIndex < currentSuggestions.length - 1) {
                        selectedIndex++;
                        highlightSuggestion();
                    }
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    if (selectedIndex > 0) {
                        selectedIndex--;
                        highlightSuggestion();
                    }
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    if (selectedIndex >= 0) {
                        selectSuggestion(currentSuggestions[selectedIndex]);
                    } else if (searchInput.value.trim().length >= 2) {
                        addToHistory(searchInput.value.trim());
                        performSearch(searchInput.value.trim());
                    }
                } else if (e.key === 'Escape') {
                    suggestionsContainer.style.display = 'none';
                    selectedIndex = -1;
                }
            });
            
            // Click outside to close suggestions
            document.addEventListener('click', function(e) {
                if (!searchInput.contains(e.target) && !suggestionsContainer.contains(e.target)) {
                    suggestionsContainer.style.display = 'none';
                }
            });
            
            // Fetch suggestions from server
            function fetchSuggestions(query) {
                fetch(`search_suggestions.php?q=${encodeURIComponent(query)}`)
                    .then(response => response.json())
                    .then(suggestions => {
                        currentSuggestions = suggestions;
                        displaySuggestions(suggestions);
                    })
                    .catch(error => {
                        console.error('Error fetching suggestions:', error);
                        suggestionsContainer.style.display = 'none';
                    });
            }
            
            // Display suggestions in UI
            function displaySuggestions(suggestions) {
                if (suggestions.length === 0) {
                    suggestionsContainer.innerHTML = '<div class="no-results">No results found</div>';
                    suggestionsContainer.style.display = 'block';
                    return;
                }
                
                suggestionsContainer.innerHTML = '';
                suggestions.forEach((suggestion, index) => {
                    const item = document.createElement('div');
                    item.className = 'suggestion-item';
                    item.innerHTML = `
                        <i class="fas ${suggestion.toLowerCase().includes('chair') ? 'fa-chair' : 
                                      suggestion.toLowerCase().includes('table') ? 'fa-table' : 
                                      suggestion.toLowerCase().includes('sofa') ? 'fa-couch' : 
                                      'fa-search'} suggestion-icon"></i>
                        <span class="suggestion-text">${suggestion}</span>
                    `;
                    item.addEventListener('click', () => selectSuggestion(suggestion));
                    suggestionsContainer.appendChild(item);
                });
                
                suggestionsContainer.style.display = 'block';
                selectedIndex = -1;
            }
            
            // Highlight selected suggestion
            function highlightSuggestion() {
                const items = suggestionsContainer.getElementsByClassName('suggestion-item');
                
                for (let i = 0; i < items.length; i++) {
                    if (i === selectedIndex) {
                        items[i].classList.add('selected');
                        items[i].scrollIntoView({ block: 'nearest' });
                    } else {
                        items[i].classList.remove('selected');
                    }
                }
            }
            
            // Select a suggestion
            function selectSuggestion(suggestion) {
                searchInput.value = suggestion;
                suggestionsContainer.style.display = 'none';
                selectedIndex = -1;
                addToHistory(suggestion);
                performSearch(suggestion);
            }
            
            // Add to search history
            function addToHistory(query) {
                // Remove if already exists
                searchHistory = searchHistory.filter(item => item !== query);
                // Add to beginning
                searchHistory.unshift(query);
                // Keep only last 5 items
                searchHistory = searchHistory.slice(0, 5);
                // Save to localStorage
                localStorage.setItem('furnitureSearchHistory', JSON.stringify(searchHistory));
                // Update UI
                renderSearchHistory();
            }
            
            // Render search history
            function renderSearchHistory() {
                historyContainer.innerHTML = '';
                searchHistory.forEach(item => {
                    const historyItem = document.createElement('div');
                    historyItem.className = 'history-item';
                    historyItem.textContent = item;
                    historyItem.addEventListener('click', () => {
                        searchInput.value = item;
                        fetchSuggestions(item);
                        performSearch(item);
                    });
                    historyContainer.appendChild(historyItem);
                });
            }
            
            // Perform search (in a real application, this would redirect to search results)
            function performSearch(query) {
                console.log(`Searching for: ${query}`);
                // In a real application, you would redirect to search results page
                // window.location.href = `search.php?q=${encodeURIComponent(query)}`;
            }
            
            // Debounce function to limit API calls
            function debounce(func, wait) {
                let timeout;
                return function executedFunction(...args) {
                    const later = () => {
                        clearTimeout(timeout);
                        func(...args);
                    };
                    clearTimeout(timeout);
                    timeout = setTimeout(later, wait);
                };
            }
        });
    </script>
</body>
</html>