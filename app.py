#!/usr/bin/env python3
import sys
import json
import re
from collections import Counter
import mysql.connector
from datetime import datetime
import statistics

class SentimentAnalyzer:
    def __init__(self):
        self.positive_words = {
            'happy', 'joy', 'love', 'great', 'good', 'excellent', 'amazing',
            'wonderful', 'fantastic', 'perfect', 'best', 'positive', 'beautiful',
            'awesome', 'brilliant', 'fabulous', 'super', 'nice', 'pleased'
        }
        
        self.negative_words = {
            'sad', 'bad', 'terrible', 'horrible', 'awful', 'pain', 'angry',
            'hate', 'worst', 'negative', 'poor', 'sorry', 'unhappy', 'miserable',
            'depressed', 'anxious', 'stress', 'fear', 'scared'
        }
    
    def analyze_sentiment(self, text):
        text_lower = text.lower()
        
        # Count positive and negative words
        words = re.findall(r'\b\w+\b', text_lower)
        positive_count = sum(1 for word in words if word in self.positive_words)
        negative_count = sum(1 for word in words if word in self.negative_words)
        
        # Calculate sentiment score (0 to 1)
        total_words = len(words)
        if total_words > 0:
            if positive_count > 0 or negative_count > 0:
                sentiment_score = positive_count / (positive_count + negative_count)
            else:
                sentiment_score = 0.5
        else:
            sentiment_score = 0.5
        
        # Determine mood
        if sentiment_score >= 0.7:
            mood = 'very positive'
        elif sentiment_score >= 0.6:
            mood = 'positive'
        elif sentiment_score >= 0.4:
            mood = 'neutral'
        elif sentiment_score >= 0.3:
            mood = 'negative'
        else:
            mood = 'very negative'
        
        # Extract keywords (most common words, excluding stop words)
        stop_words = {'the', 'and', 'is', 'in', 'to', 'of', 'it', 'that', 'this', 'was', 'for', 'with'}
        filtered_words = [word for word in words if word not in stop_words and len(word) > 3]
        word_freq = Counter(filtered_words)
        keywords = [word for word, _ in word_freq.most_common(5)]
        
        return {
            'sentiment_score': round(sentiment_score, 4),
            'mood': mood,
            'keywords': keywords,
            'word_count': total_words,
            'reading_time_minutes': max(1, total_words // 200),
            'positive_words': positive_count,
            'negative_words': negative_count
        }
    
    def generate_stats(self, user_id):
        try:
            conn = mysql.connector.connect(
                host='localhost',
                user='root',
                password='',
                database='zenith_canvas'
            )
            
            cursor = conn.cursor(dictionary=True)
            
            # Get basic stats
            cursor.execute("""
                SELECT 
                    COUNT(*) as total_entries,
                    AVG(sentiment_score) as avg_sentiment,
                    MIN(created_at) as first_entry,
                    MAX(created_at) as last_entry
                FROM diary_entries 
                WHERE user_id = %s
            """, (user_id,))
            
            stats = cursor.fetchone()
            
            # Get mood distribution
            cursor.execute("""
                SELECT mood, COUNT(*) as count
                FROM diary_entries 
                WHERE user_id = %s AND mood IS NOT NULL
                GROUP BY mood
            """, (user_id,))
            
            moods = cursor.fetchall()
            
            # Get monthly activity
            cursor.execute("""
                SELECT 
                    DATE_FORMAT(created_at, '%Y-%m') as month,
                    COUNT(*) as entries
                FROM diary_entries 
                WHERE user_id = %s
                GROUP BY DATE_FORMAT(created_at, '%Y-%m')
                ORDER BY month
            """, (user_id,))
            
            monthly = cursor.fetchall()
            
            cursor.close()
            conn.close()
            
            # Calculate writing streak
            streak = self.calculate_streak(user_id)
            
            return {
                'basic_stats': stats,
                'mood_distribution': moods,
                'monthly_activity': monthly,
                'writing_streak': streak,
                'processed_at': datetime.now().isoformat()
            }
            
        except Exception as e:
            return {'error': str(e)}
    
    def calculate_streak(self, user_id):
        try:
            conn = mysql.connector.connect(
                host='localhost',
                user='root',
                password='',
                database='zenith_canvas'
            )
            
            cursor = conn.cursor()
            
            cursor.execute("""
                SELECT DISTINCT DATE(created_at) as date
                FROM diary_entries 
                WHERE user_id = %s
                ORDER BY date DESC
            """, (user_id,))
            
            dates = [row[0] for row in cursor.fetchall()]
            cursor.close()
            conn.close()
            
            if not dates:
                return 0
            
            streak = 1
            current_date = dates[0]
            
            for date in dates[1:]:
                if (current_date - date).days == 1:
                    streak += 1
                    current_date = date
                else:
                    break
            
            return streak
            
        except:
            return 0

def main():
    if len(sys.argv) < 2:
        print(json.dumps({'error': 'No command provided'}))
        return
    
    command = sys.argv[1]
    analyzer = SentimentAnalyzer()
    
    if command == 'analyze':
        if len(sys.argv) < 3:
            print(json.dumps({'error': 'No text provided'}))
            return
        
        text = sys.argv[2]
        result = analyzer.analyze_sentiment(text)
        print(json.dumps(result))
        
    elif command == 'stats':
        if len(sys.argv) < 3:
            print(json.dumps({'error': 'No user ID provided'}))
            return
        
        try:
            user_id = int(sys.argv[2])
            result = analyzer.generate_stats(user_id)
            print(json.dumps(result))
        except ValueError:
            print(json.dumps({'error': 'Invalid user ID'}))
    
    elif command == 'health':
        print(json.dumps({
            'status': 'healthy',
            'service': 'Zenith Canvas Python API',
            'timestamp': datetime.now().isoformat()
        }))
    
    else:
        print(json.dumps({'error': f'Unknown command: {command}'}))

if __name__ == '__main__':
    main()