import re
from textblob import TextBlob
from collections import Counter
import nltk
from nltk.sentiment import SentimentIntensityAnalyzer
from datetime import datetime

# Download required NLTK data
try:
    nltk.data.find('vader_lexicon')
except:
    nltk.download('vader_lexicon')

class DiaryProcessor:
    def __init__(self):
        self.sia = SentimentIntensityAnalyzer()
        self.color_moods = {
            '#4f46e5': 'focused',      # Indigo
            '#10b981': 'happy',        # Emerald
            '#f59e0b': 'reflective',   # Amber
            '#ef4444': 'passionate',   # Red
            '#3b82f6': 'calm',         # Blue
            '#8b5cf6': 'creative',     # Violet
            '#ec4899': 'emotional',    # Pink
            '#14b8a6': 'analytical'    # Teal
        }
    
    def analyze_sentiment(self, text):
        """
        Analyze sentiment using multiple methods
        """
        # TextBlob sentiment
        blob = TextBlob(text)
        polarity = blob.sentiment.polarity  # -1 to 1
        subjectivity = blob.sentiment.subjectivity  # 0 to 1
        
        # VADER sentiment
        vader_scores = self.sia.polarity_scores(text)
        
        # Combined score (normalized to 0-1)
        combined_score = (polarity + 1) / 2  # Convert -1 to 1 range to 0 to 1
        
        # Determine mood based on score
        if combined_score >= 0.7:
            mood = 'very positive'
        elif combined_score >= 0.6:
            mood = 'positive'
        elif combined_score >= 0.4:
            mood = 'neutral'
        elif combined_score >= 0.3:
            mood = 'negative'
        else:
            mood = 'very negative'
        
        # Extract keywords
        keywords = self.extract_keywords(text)
        
        return {
            'sentiment_score': round(combined_score, 4),
            'polarity': round(polarity, 4),
            'subjectivity': round(subjectivity, 4),
            'vader_compound': round(vader_scores['compound'], 4),
            'mood': mood,
            'keywords': keywords[:5],  # Top 5 keywords
            'word_count': len(text.split()),
            'reading_time_minutes': max(1, len(text.split()) // 200)
        }
    
    def extract_keywords(self, text, num_keywords=10):
        """
        Extract important keywords from text
        """
        # Remove stopwords and get most common words
        stopwords = set(['the', 'and', 'is', 'in', 'to', 'of', 'it', 'that', 'this', 'was', 'for'])
        words = re.findall(r'\b[a-zA-Z]{3,}\b', text.lower())
        filtered_words = [word for word in words if word not in stopwords]
        
        # Get frequency
        word_freq = Counter(filtered_words)
        return [word for word, _ in word_freq.most_common(num_keywords)]
    
    def generate_summary(self, entries):
        """
        Generate a summary from multiple entries
        """
        if not entries:
            return {"error": "No entries to summarize"}
        
        # Combine all content
        all_content = " ".join([entry['content'] for entry in entries])
        
        # Analyze overall sentiment
        overall_analysis = self.analyze_sentiment(all_content)
        
        # Calculate statistics
        total_entries = len(entries)
        total_words = sum(len(entry['content'].split()) for entry in entries)
        
        # Get date range
        dates = [datetime.strptime(str(entry['created_at']), '%Y-%m-%d %H:%M:%S') 
                 for entry in entries]
        date_range = f"{min(dates).strftime('%Y-%m-%d')} to {max(dates).strftime('%Y-%m-%d')}"
        
        # Get most common moods
        moods = [entry.get('mood', 'neutral') for entry in entries]
        mood_distribution = Counter(moods)
        
        # Extract common themes
        all_keywords = []
        for entry in entries:
            analysis = self.analyze_sentiment(entry['content'])
            all_keywords.extend(analysis['keywords'])
        
        common_themes = Counter(all_keywords).most_common(10)
        
        return {
            'summary': {
                'total_entries': total_entries,
                'total_words': total_words,
                'average_words_per_entry': round(total_words / total_entries, 1),
                'date_range': date_range,
                'overall_sentiment': overall_analysis['mood'],
                'overall_sentiment_score': overall_analysis['sentiment_score']
            },
            'mood_distribution': dict(mood_distribution),
            'common_themes': [theme[0] for theme in common_themes],
            'writing_frequency': self.calculate_writing_frequency(dates),
            'generated_at': datetime.now().isoformat()
        }
    
    def calculate_writing_frequency(self, dates):
        """
        Calculate writing frequency patterns
        """
        if len(dates) < 2:
            return {"average_days_between_entries": 0, "most_active_day": "N/A"}
        
        # Sort dates
        dates.sort()
        
        # Calculate average days between entries
        total_days = (dates[-1] - dates[0]).days
        average_days = total_days / len(dates) if total_days > 0 else 0
        
        # Find most active day of week
        day_names = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday']
        day_counts = Counter(date.strftime('%A') for date in dates)
        most_active_day = day_counts.most_common(1)[0][0] if day_counts else "N/A"
        
        return {
            'average_days_between_entries': round(average_days, 1),
            'most_active_day': most_active_day,
            'entries_per_week': round(len(dates) / (total_days / 7), 1) if total_days > 0 else 0
        }
    
    def suggest_color(self, text):
        """
        Suggest color based on text content
        """
        analysis = self.analyze_sentiment(text)
        sentiment = analysis['sentiment_score']
        
        # Map sentiment to colors
        if sentiment >= 0.7:
            return '#10b981'  # Emerald for very positive
        elif sentiment >= 0.6:
            return '#14b8a6'  # Teal for positive
        elif sentiment >= 0.5:
            return '#3b82f6'  # Blue for slightly positive
        elif sentiment >= 0.4:
            return '#4f46e5'  # Indigo for neutral
        elif sentiment >= 0.3:
            return '#f59e0b'  # Amber for slightly negative
        else:
            return '#ef4444'  # Red for negative

# Create global instance
processor = DiaryProcessor()

# Convenience functions
def analyze_sentiment(text):
    return processor.analyze_sentiment(text)

def generate_summary(entries):
    return processor.generate_summary(entries)

def suggest_color(text):
    return processor.suggest_color(text)

if __name__ == "__main__":
    # Test the processor
    test_text = "Today was an amazing day! I accomplished so much and felt really productive. I'm excited for what tomorrow brings."
    result = analyze_sentiment(test_text)
    print("Test Analysis:", result)
    
    suggested_color = suggest_color(test_text)
    print("Suggested Color:", suggested_color)