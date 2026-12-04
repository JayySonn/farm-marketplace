package com.nongsan.controller.web;

import com.nongsan.dto.ProductDetailDto;
import com.nongsan.dto.ReviewDto;
import com.nongsan.service.ProductService;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.stereotype.Controller;
import org.springframework.ui.Model;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.PathVariable;
import org.springframework.web.bind.annotation.RequestParam;

import java.util.Optional;
import java.util.List;

@Controller
public class ProductController {

    @Autowired
    private ProductService productService;

    @GetMapping({"/chi-tiet/{id}"})
    public String productDetailById(@PathVariable("id") Integer id, Model model) {
        return renderProductDetail(id, null, model);
    }

    @GetMapping("/chi-tiet")
    public String productDetail(
            @RequestParam(value = "id", required = false) Integer id,
            @RequestParam(value = "ten", required = false) String ten,
            Model model
    ) {
        return renderProductDetail(id, ten, model);
    }

    private String renderProductDetail(Integer id, String ten, Model model) {
        Optional<ProductDetailDto> productOpt = Optional.empty();

        if (id != null) {
            productOpt = productService.getProductById(id);
        } else if (ten != null && !ten.trim().isEmpty()) {
            productOpt = productService.getProductByName(ten.trim());
        }

        if (productOpt.isEmpty()) {
            return "redirect:/";
        }

        ProductDetailDto product = productOpt.get();
        List<ReviewDto> reviews = productService.getReviewsByProduct(product.maNS());
        Double averageRating = productService.getAverageRating(product.maNS());
        long reviewCount = productService.getReviewCount(product.maNS());

        model.addAttribute("product", product);
        model.addAttribute("reviews", reviews);
        model.addAttribute("averageRating", averageRating);
        model.addAttribute("reviewCount", reviewCount);

        return "product/product-detail";
    }
}
