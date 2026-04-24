import re

with open("index.php", "r", encoding="utf-8") as f:
    text = f.read()

# 1. Remove hero video layer
text = re.sub(r'<div class="hero-bg">.*?</div>', '', text, flags=re.DOTALL)

# 2. Remove doctors section completely
text = re.sub(r'<section id="doctors".*?</section>', '', text, flags=re.DOTALL)

# 3. Remove stats section completely
text = re.sub(r'<section id="stats".*?</section>', '', text, flags=re.DOTALL)

# 4. Color the features section
text = text.replace('background: rgba(18,25,33,0.9);', 'background: #ffffff; border-top: none; box-shadow: 0 5px 15px rgba(0,0,0,0.05); margin-bottom: 2rem;')
text = text.replace('color: white;}', 'color: #333333;}')
text = text.replace('color: var(--secondary);', 'color: var(--primary);')
text = text.replace('background: rgba(255,255,255,0.05);', 'background: #ffffff; box-shadow: 0 5px 15px rgba(0,0,0,0.08);')

with open("index.php", "w", encoding="utf-8") as f:
    f.write(text)

print("Done")
