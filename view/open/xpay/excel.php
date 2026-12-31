<script>
    // 仅在用户选择导入或下载模板时加载解析库。工作簿始终在浏览器内处理。
    const goodsExcel = (() => {
        const headers = ['道具id', '道具名称', '道具图片', '道具价格', '备注']

        async function load() {
            if (!window.XLSX) {
                try {
                    await $.ajax({
                        url: '/statics/admin/sheetjs/0.20.3/xlsx.mini.min.js',
                        dataType: 'script', cache: true, global: false, timeout: 15000
                    })
                } catch (e) {
                    throw new Error('Excel 组件加载失败，请检查静态资源后重试')
                }
            }
            return window.XLSX
        }

        function download(XLSX) {
            const book = XLSX.utils.book_new()
            XLSX.utils.book_append_sheet(book, XLSX.utils.aoa_to_sheet([headers]), 'Sheet1')
            XLSX.writeFile(book, '道具导入模板.xlsx')
        }

        function validImage(url) {
            try {
                const image = new URL(url)
                return /^https?:\/\//i.test(url) && !/\s/.test(url) && (
                    /\.(jpe?g|png)$/i.test(image.pathname) ||
                    /^https:\/\/wxaintpcos\.wxqcloud\.qq\.com\.cn\/public\/[\w-]+\/WxaVirtualPay\/[\w-]+(?:\?[^#]*)?$/.test(url)
                )
            } catch (e) {
                return false
            }
        }

        function value(cell) {
            return cell && cell.v != null ? String(cell.v).trim() : ''
        }

        function parseRow(cells) {
            if (cells.some(cell => cell && (cell.f || cell.t === 'e' || cell.t === 'd'))) {
                throw new Error('请将公式、错误值或日期改为文本或数字')
            }
            const [id, name, image, price, remark] = cells
            if (id && id.t === 'n' && (!Number.isInteger(id.v) || id.v >= 1e15)) {
                throw new Error('请将道具 ID 按文本填写，避免数字精度丢失')
            }
            // 数字单元格可能通过格式保留前导零。价格则读取原值，避免显示格式掩盖多余的小数位。
            const goodsId = id && id.t === 'n' && /^\d+$/.test(id.w) ? id.w : value(id)
            // 复用模板时，单元格文字可能已更新而超链接仍指向旧图。
            const imageText = value(image)
            const item = {
                goods_id: goodsId, name: value(name), price: value(price),
                item_url: image && image.l && !validImage(imageText) ? image.l.Target.trim() : imageText,
                remark: value(remark) || value(name)
            }
            if (!/^[A-Za-z0-9_-]{1,20}$/.test(item.goods_id)) throw new Error('道具 ID 限 1–20 位字母、数字、下划线或短横线')
            if (!item.name || Array.from(item.name).length > 20) throw new Error('道具名称限 1–20 字')
            if (Array.from(item.remark).length > 1024) throw new Error('备注最多 1024 字')
            if (!validImage(item.item_url)) throw new Error('请填写 JPG、PNG 或微信道具图片地址')
            const parts = /^(\d{1,16})(?:\.(\d{1,2}))?$/.exec(item.price)
            if (!parts || !/[1-9]/.test(item.price)) throw new Error('道具价格须大于 0，最多两位小数（元）')
            item.price = parts[1] + '.' + (parts[2] || '').padEnd(2, '0')
            return item
        }

        function parse(XLSX, buffer, existing) {
            let sheet
            try {
                const bytes = new Uint8Array(buffer)
                if (bytes[0] !== 0x50 || bytes[1] !== 0x4b) throw new Error()
                const book = XLSX.read(bytes, {type: 'array', sheets: 0, cellHTML: false, cellDates: true})
                sheet = book.Sheets[book.SheetNames[0]]
            } catch (e) {
                throw new Error('无法读取工作簿，请选择未加密的 .xlsx 文件')
            }

            // 只遍历有内容的单元格，保留 Excel 原行号，忽略整行空白和尾部空格式。
            const rows = new Map()
            for (const address of Object.keys(sheet || {})) {
                if (address.startsWith('!')) continue
                const cell = sheet[address]
                if (!value(cell) && !cell.l && !cell.f) continue
                const {r, c} = XLSX.utils.decode_cell(address)
                if (!rows.has(r)) rows.set(r, [])
                rows.get(r)[c] = cell
            }
            const numbers = Array.from(rows.keys()).sort((a, b) => a - b)
            if (!numbers.length) throw new Error('首个工作表为空')
            const titles = rows.get(numbers.shift()).map(cell => value(cell).replace(/\s/g, '').toLowerCase())
            const columns = headers.map(header => {
                const index = titles.indexOf(header)
                if (index < 0) throw new Error('缺少表头「' + header + '」，请使用道具导入模板')
                if (index !== titles.lastIndexOf(header)) throw new Error('表头「' + header + '」重复')
                return index
            })

            const retained = existing.filter(row => Object.values(row).some(field => field.trim()))
            const ids = new Set(retained.map(row => row.goods_id.trim()))
            const added = []
            const errors = []
            for (const number of numbers) {
                const cells = columns.map(column => rows.get(number)[column])
                if (!cells.some(Boolean)) continue
                try {
                    const item = parseRow(cells)
                    if (ids.has(item.goods_id)) throw new Error('道具 ID「' + item.goods_id + '」重复')
                    ids.add(item.goods_id)
                    added.push(item)
                } catch (e) {
                    errors.push('第 ' + (number + 1) + ' 行：' + e.message)
                }
            }
            if (errors.length) throw new Error('未导入，共 ' + errors.length + ' 行有误。' + errors.slice(0, 5).join('；'))
            if (!added.length) throw new Error('首个工作表没有可导入的道具')
            return {rows: retained.concat(added), count: added.length}
        }

        return { load, download, parse, validImage }
    })()
</script>
