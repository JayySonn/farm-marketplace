package com.nongsan.controller.web;

import com.nongsan.dto.FlashSaleDto;
import com.nongsan.dto.FlashSaleItemDto;
import com.nongsan.dto.NewsDto;
import com.nongsan.dto.ProductCardDto;
import com.nongsan.dto.CategoryDto;
import com.nongsan.service.CommonService;
import com.nongsan.service.ProductService;
import com.nongsan.util.FlashSaleTime;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.data.domain.Page;
import org.springframework.stereotype.Controller;
import org.springframework.ui.Model;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.RequestParam;

import java.math.BigDecimal;
import java.util.List;
import java.util.Optional;

@Controller
public class HomeController {

    @Autowired
    private ProductService productService;

    @Autowired
    private CommonService commonService;

    @GetMapping("/")
    public String index(
            @RequestParam(value = "search", required = false) String search,
            @RequestParam(value = "price", required = false) String price,
            @RequestParam(value = "page", defaultValue = "0") int page,
            Model model
    ) {
        BigDecimal minGia = null;
        BigDecimal maxGia = null;

        if ("1".equals(price)) {
            maxGia = new BigDecimal("50000");
        } else if ("2".equals(price)) {
            minGia = new BigDecimal("50000");
            maxGia = new BigDecimal("100000");
        } else if ("3".equals(price)) {
            minGia = new BigDecimal("100000");
        }

        Page<ProductCardDto> productPage = productService.getFilteredProducts(search, null, minGia, maxGia, Math.max(0, page), 12);
        List<CategoryDto> categories = productService.getAllCategories();
        List<ProductCardDto> topBestSellers = productService.getTopBestSellers(5);
        NewsDto tinHot = commonService.getHotNews();

        // Flash sale
        Optional<FlashSaleDto> activeFlashSale = productService.getActiveFlashSale();
        List<FlashSaleItemDto> flashSaleItems = List.of();
        if (activeFlashSale.isPresent()) {
            flashSaleItems = productService.getFlashSaleItems(activeFlashSale.get().maFS());
            model.addAttribute(
                    "flashSaleEndTimeMillis",
                    FlashSaleTime.toEpochMilli(activeFlashSale.get().thoiGianKetThuc())
            );
        }

        model.addAttribute("products", productPage);
        model.addAttribute("categories", categories);
        model.addAttribute("topBestSellers", topBestSellers);
        model.addAttribute("tinHot", tinHot);
        model.addAttribute("flashSaleItems", flashSaleItems);
        model.addAttribute("search", search != null ? search : "");
        model.addAttribute("price", price != null ? price : "");

        return "public/index";
    }
}
