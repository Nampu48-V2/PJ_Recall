const express = require('express');
const ExcelJS = require('exceljs');
const cors = require('cors');
const path = require('path');

const app = express();
app.use(cors());
app.use(express.json());

// ... (โค้ดส่วนบนของ server.js เหมือนเดิม)

async function readExcelFile(fileName) {
    const filePath = path.join(__dirname, fileName);
    const workbook = new ExcelJS.Workbook();

    try {
        await workbook.xlsx.readFile(filePath);
        let sheetsData = {};

        workbook.eachSheet((worksheet) => {
            let rows = [];

            worksheet.eachRow((row, rowNumber) => {
                if (rowNumber > 1) { // ข้าม header
                    rows.push({
                        user: row.getCell(1).text || row.getCell(1).value,
                        id_card: row.getCell(2).text || row.getCell(2).value,
                        dmy: row.getCell(3).value,
                        department: row.getCell(4).text || row.getCell(4).value,
                        education_level: row.getCell(5).text || row.getCell(5).value,
                        email: row.getCell(6).text || row.getCell(6).value
                    });
                }
            });

            sheetsData[worksheet.name] = rows; // ✔ ต้องอยู่ตรงนี้
        });

        return sheetsData;
    } catch (e) {
        console.error(e);
        return {};
    }
}


app.get('/api/get-excel', async (req, res) => {
    try {
        const results = {
            student: await readExcelFile('data_student.xlsx'),
            teacher: await readExcelFile('data_teacher.xlsx'),
            admin: await readExcelFile('data_admin.xlsx')
        };
        res.json(results);
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

app.listen(3000, () => console.log('API running on http://localhost:3000'));