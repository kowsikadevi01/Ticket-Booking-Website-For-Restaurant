from reportlab.lib.pagesizes import A4
from reportlab.lib import colors
from reportlab.platypus import SimpleDocTemplate, Table, TableStyle, Paragraph, Spacer
from reportlab.lib.styles import getSampleStyleSheet

# PDF file path (change if needed)
pdf_file = "Biryani_Festival_Report.pdf"

# Create document
doc = SimpleDocTemplate(pdf_file, pagesize=A4)
styles = getSampleStyleSheet()
elements = []

# Title
title = Paragraph("<b>HOTEL PAVIESH PARK</b><br/>UNLIMITED BIRIYANI FESTIVAL – 2.0", styles['Title'])
elements.append(title)
elements.append(Spacer(1, 20))

# Category Table
category_data = [
    ["Category", "Amount"],
    ["Ticket Sell", "367"],
    ["Cash Ticket", "₹9,475"],
    ["Online Ticket", "₹1,29,845"],
    ["25% OFF", "₹84,150"],
    ["10% OFF", "₹33,220"],
    ["Full Price", "₹21,951"]
]

category_table = Table(category_data, colWidths=[200, 200])
category_table.setStyle(TableStyle([
    ('BACKGROUND', (0, 0), (-1, 0), colors.lightgrey),
    ('TEXTCOLOR', (0, 0), (-1, 0), colors.black),
    ('ALIGN', (0, 0), (-1, -1), 'CENTER'),
    ('FONTNAME', (0, 0), (-1, 0), 'Helvetica-Bold'),
    ('FONTSIZE', (0, 0), (-1, -1), 11),
    ('BOTTOMPADDING', (0, 0), (-1, 0), 10),
    ('GRID', (0, 0), (-1, -1), 0.5, colors.grey)
]))
elements.append(category_table)
elements.append(Spacer(1, 20))

# Ticket Breakdown
breakdown_title = Paragraph("<b>🎟 Ticket Breakdown</b>", styles['Heading2'])
elements.append(breakdown_title)
elements.append(Spacer(1, 10))

breakdown_data = [
    ["Type", "Adult", "Kid", "Total"],
    ["Full Price", "39", "10", "49"],
    ["25% OFF", "212", "26", "238"],
    ["10% OFF", "68", "12", "80"]
]

breakdown_table = Table(breakdown_data, colWidths=[150, 100, 100, 100])
breakdown_table.setStyle(TableStyle([
    ('BACKGROUND', (0, 0), (-1, 0), colors.lightgrey),
    ('TEXTCOLOR', (0, 0), (-1, 0), colors.black),
    ('ALIGN', (0, 0), (-1, -1), 'CENTER'),
    ('FONTNAME', (0, 0), (-1, 0), 'Helvetica-Bold'),
    ('FONTSIZE', (0, 0), (-1, -1), 11),
    ('BOTTOMPADDING', (0, 0), (-1, 0), 10),
    ('GRID', (0, 0), (-1, -1), 0.5, colors.grey)
]))
elements.append(breakdown_table)
elements.append(Spacer(1, 20))

# Grand Total
grand_total = Paragraph("<b>📌 Grand Total Tickets = 367</b>", styles['Heading3'])
elements.append(grand_total)

# Build PDF
doc.build(elements)

print(f"✅ PDF generated successfully: {pdf_file}")
